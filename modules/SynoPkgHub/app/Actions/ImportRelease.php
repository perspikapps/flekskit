<?php

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Enums\BuildStatus;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
use Modules\SynoPkgHub\Enums\VersionStatus;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Description;
use Modules\SynoPkgHub\Models\DisplayName;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\Icon;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Language;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Modules\SynoPkgHub\Models\Version;
use Modules\SynoPkgHub\Utils\SPK;
use Throwable;

/**
 * ImportRelease Action
 *
 * The single writer of Package/Version/Build for one GitHub release tag.
 * Given a repository and a tag, it declares (or refreshes) the Package and
 * Version rows, downloads every non-debug .spk asset on the release,
 * parses its INFO manifest, and populates the resulting Build (and the
 * Package/Version/Description/DisplayName/Icon fields the manifest
 * declares). Every entry point into the import pipeline - the GitHub
 * webhook, the "Sync Releases"/"Trigger Import" Filament actions, and the
 * `synopkghub:import` command - ends up calling this same action, directly
 * or via ImportReleaseJob, so there is exactly one place that decides what
 * a Version/Build looks like.
 *
 * Writes one ImportLog (type=import_release) per call.
 */
class ImportRelease
{
    /**
     * Import one GitHub release tag for one declared repository.
     *
     * @param  array<string, mixed>|null  $releasePayload  The GitHub release
     *                                                     payload, when already known (e.g. from a webhook). Fetched from the
     *                                                     GitHub API when omitted, so every other caller only needs a tag.
     * @return array{status: VersionStatus, spk_assets: int, builds_ready: int}
     *
     * @throws Exception
     */
    public function handle(
        int $repositoryId,
        string $releaseTag,
        string $triggeredBy = 'command',
        ?array $releasePayload = null,
    ): array {
        $repository = PackageGitRepository::findOrFail($repositoryId);
        $githubPath = ltrim(parse_url($repository->url, PHP_URL_PATH) ?? '', '/');

        try {
            $result = $this->importRelease($repository, $githubPath, $releaseTag, $releasePayload);

            ImportLog::create([
                'github_repository_id' => $repository->id,
                'team_id' => $repository->team_id,
                'release_tag' => $releaseTag,
                'triggered_by' => $triggeredBy,
                'type' => ImportLogType::ImportRelease,
                'status' => ImportStatus::Successful,
                'packages_found' => $result['spk_assets'],
                'builds_created' => $result['builds_ready'],
                'missing_flag' => $result['status'] === VersionStatus::Missing,
                'error_message' => null,
            ]);

            return $result;
        } catch (Exception $e) {
            ImportLog::create([
                'github_repository_id' => $repository->id,
                'team_id' => $repository->team_id,
                'release_tag' => $releaseTag,
                'triggered_by' => $triggeredBy,
                'type' => ImportLogType::ImportRelease,
                'status' => ImportStatus::Failed,
                'packages_found' => 0,
                'builds_created' => 0,
                'missing_flag' => true,
                'error_message' => $e->getMessage(),
            ]);

            Log::error('SynoPkgHub: ImportRelease failed', [
                'repository_id' => $repositoryId,
                'release_tag' => $releaseTag,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * @return array{status: VersionStatus, spk_assets: int, builds_ready: int}
     *
     * @throws Exception
     */
    private function importRelease(
        PackageGitRepository $repository,
        string $githubPath,
        string $releaseTag,
        ?array $releasePayload,
    ): array {
        $release = $releasePayload ?? $this->fetchRelease($githubPath, $releaseTag);

        // GitHub release name/body are only placeholders for a brand-new
        // package: once a .spk has been parsed, applySpkMetadata() owns
        // name/description, and a later import (or a failed re-import) must
        // not overwrite them with another release's title/notes.
        $package = Package::firstOrCreate(
            ['package' => $githubPath, 'github_repository_id' => $repository->id],
            [
                'name' => $release['name'] ?? basename($githubPath),
                'url' => "https://github.com/{$githubPath}",
                'description' => $release['body'] ?? null,
            ]
        );

        $spkAssets = collect($release['assets'] ?? [])
            ->filter(fn (array $asset) => self::isValidSpkAsset($asset['name'] ?? ''))
            ->values();

        $version = Version::updateOrCreate(
            ['package_id' => $package->id, 'version' => $releaseTag],
            [
                'upstream_version' => $releaseTag,
                'changelog' => $release['body'] ?? '',
                'insert_date' => now(),
                'status' => VersionStatus::Declared,
                'spk_download_url' => $spkAssets->first()['browser_download_url'] ?? null,
            ]
        );

        if ($spkAssets->isEmpty()) {
            $version->update(['status' => VersionStatus::Missing]);

            return ['status' => VersionStatus::Missing, 'spk_assets' => 0, 'builds_ready' => 0];
        }

        $firmwares = Firmware::all();
        $builds = $spkAssets->map(fn (array $asset) => $this->importAsset($package, $version, $asset, $firmwares));

        $readyCount = $builds->filter(fn (Build $build) => $build->status === BuildStatus::Ready)->count();
        $version->update(['status' => $readyCount > 0 ? VersionStatus::Imported : VersionStatus::Failed]);

        return [
            'status' => $readyCount > 0 ? VersionStatus::Imported : VersionStatus::Failed,
            'spk_assets' => $spkAssets->count(),
            'builds_ready' => $readyCount,
        ];
    }

    /**
     * Fetch a specific release by tag from the GitHub API.
     *
     * @return array<string, mixed>
     *
     * @throws Exception
     */
    private function fetchRelease(string $githubPath, string $releaseTag): array
    {
        $response = Http::withHeaders(['Accept' => 'application/vnd.github+json'])
            ->get("https://api.github.com/repos/{$githubPath}/releases/tags/{$releaseTag}");

        if ($response->failed()) {
            throw new Exception("Failed to fetch release {$releaseTag} from GitHub for {$githubPath}: HTTP {$response->status()}");
        }

        return $response->json();
    }

    /**
     * Download and parse one .spk asset, creating/updating its Build row.
     * Never throws - a single bad asset must not abort the rest of the
     * release; failures are recorded as BuildStatus::Failed and logged.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Firmware>  $firmwares
     */
    private function importAsset(Package $package, Version $version, array $asset, Collection $firmwares): Build
    {
        $assetId = (string) $asset['id'];
        $downloadUrl = $asset['browser_download_url'];
        $firmware = $this->inferFirmware($asset['name'] ?? '', $firmwares);

        $existing = Build::where('version_id', $version->id)->where('asset_id', $assetId)->first()
            ?? Build::where('version_id', $version->id)->where('url', $downloadUrl)->first();

        [$status, $spk, $downloadedFile] = $this->downloadAndParse($downloadUrl, $existing?->id ?? 'new');

        if ($existing && $existing->status === BuildStatus::Ready && $status !== BuildStatus::Ready) {
            // A transient re-import failure (network hiccup, GitHub hiccup)
            // must never regress a build that already succeeded before -
            // its .spk is still on disk and still valid. Leave it exactly
            // as-is rather than overwriting Ready data with a Failed status.
            Log::warning('SynoPkgHub: re-import failed for an already-Ready build, leaving its prior data untouched', [
                'build_id' => $existing->id,
                'download_url' => $downloadUrl,
            ]);

            if (isset($downloadedFile) && file_exists($downloadedFile)) {
                unlink($downloadedFile);
            }

            return $existing;
        }

        $buildData = [
            'asset_id' => $assetId,
            'url' => $downloadUrl,
            'firmware_id' => $firmware?->id,
            'insert_date' => now(),
            'status' => $status,
        ];

        if ($status === BuildStatus::Ready) {
            $buildData = array_merge($buildData, $this->readySpkFields($spk, $downloadedFile));
        }

        if ($existing) {
            // A build only auto-activates the moment it first becomes Ready.
            // Once it has been Ready before, `active` is the owner's own
            // Filament toggle and must never be overwritten by a re-import.
            if ($existing->status !== BuildStatus::Ready && $status === BuildStatus::Ready) {
                $buildData['active'] = true;
            }

            $existing->update($buildData);
            $build = $existing;
        } else {
            $buildData['active'] = $status === BuildStatus::Ready;
            $build = Build::create(array_merge($buildData, ['version_id' => $version->id]));
        }

        if ($status === BuildStatus::Ready) {
            $this->syncArchitectures($build, $spk);
            $this->applySpkMetadata($package, $version, $spk);
            $this->syncDescriptions($version, $spk);
            $this->syncIcons($version, $spk);

            if (isset($downloadedFile)) {
                $this->storeSpkFile($build, $downloadedFile);
            }
        }

        if (isset($downloadedFile) && file_exists($downloadedFile)) {
            unlink($downloadedFile);
        }

        return $build;
    }

    /**
     * Download a .spk to a temp file and attempt to parse it. Returns the
     * outcome status, the parsed SPK (null on failure), and the temp file
     * path (null if the download itself failed).
     *
     * @return array{0: BuildStatus, 1: SPK|null, 2: string|null}
     */
    private function downloadAndParse(string $downloadUrl, int|string $buildIdForLog): array
    {
        // PharData requires a recognised file extension even with an
        // explicit format hint, so tempnam()'s extension-less name won't do.
        $tmpFile = sys_get_temp_dir().'/synopkg_spk_'.bin2hex(random_bytes(8)).'.spk';

        try {
            $response = Http::sink($tmpFile)->get($downloadUrl);

            if ($response->failed() || filesize($tmpFile) === 0) {
                Log::warning('SynoPkgHub: failed to download .spk asset', [
                    'build_id' => $buildIdForLog,
                    'download_url' => $downloadUrl,
                ]);

                if (file_exists($tmpFile)) {
                    unlink($tmpFile);
                }

                return [BuildStatus::Failed, null, null];
            }

            return [BuildStatus::Ready, new SPK($tmpFile), $tmpFile];
        } catch (Throwable $e) {
            Log::warning('SynoPkgHub: failed to parse .spk asset', [
                'build_id' => $buildIdForLog,
                'download_url' => $downloadUrl,
                'error' => $e->getMessage(),
            ]);

            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }

            return [BuildStatus::Failed, null, null];
        }
    }

    /**
     * Build column values derived from a successfully parsed .spk, minus
     * the storage path (only known once the file is actually copied).
     *
     * @return array<string, mixed>
     */
    private function readySpkFields(SPK $spk, string $downloadedFile): array
    {
        return [
            'checksum' => md5_file($downloadedFile),
            'size' => filesize($downloadedFile),
            'extract_size' => isset($spk->info['extractsize']) ? (int) $spk->info['extractsize'] : null,
        ];
    }

    /**
     * Copy the downloaded .spk into permanent storage and record its path.
     */
    private function storeSpkFile(Build $build, string $downloadedFile): void
    {
        $spkDir = storage_path('app/spk');

        if (! is_dir($spkDir)) {
            mkdir($spkDir, 0755, true);
        }

        $filename = "{$build->id}.spk";
        copy($downloadedFile, $spkDir.'/'.$filename);

        $build->update(['path' => $filename]);
    }

    /**
     * Determine whether a release asset filename is a valid (non-debug) .spk file.
     */
    public static function isValidSpkAsset(string $name): bool
    {
        if (pathinfo($name, PATHINFO_EXTENSION) !== 'spk') {
            return false;
        }

        return ! str_contains(strtolower($name), 'debug');
    }

    /**
     * Infer the target firmware from a .spk filename. There is no INFO-file
     * signal for this (unlike architecture), so filename tokens are the
     * only source available. Tokenises on `-`, `.` and `_`, then checks
     * each token against firmware version/type values (case-insensitive).
     * Falls back to the firmware with the lowest id when nothing matches.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Firmware>  $firmwares
     */
    private function inferFirmware(string $name, Collection $firmwares): ?Firmware
    {
        $tokens = preg_split('/[-._]/', strtolower(pathinfo($name, PATHINFO_FILENAME)));

        foreach ($tokens as $token) {
            $token = trim($token);

            if ($token === '') {
                continue;
            }

            foreach ($firmwares as $firmware) {
                if (
                    stripos((string) $firmware->version, $token) !== false
                    || stripos((string) $firmware->type, $token) !== false
                ) {
                    return $firmware;
                }
            }
        }

        return $firmwares->sortBy('id')->first();
    }

    /**
     * Replace the build's architecture associations with the ones declared
     * by the .spk's own INFO `arch` key - a space-separated list of DSM
     * architecture codes, or "noarch" - the authoritative source SSpkS
     * (github.com/jdel/sspks) itself reads. A filename can't reliably
     * signal this (real filenames use generic labels like "x86_64", not
     * the DSM codenames Architecture rows are keyed on), so this is the
     * only source used.
     */
    private function syncArchitectures(Build $build, SPK $spk): void
    {
        if (! isset($spk->info['arch'])) {
            return;
        }

        $architectureIds = collect(preg_split('/\s+/', trim($spk->info['arch']), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn (string $code) => Architecture::findByCode($code, true)?->id)
            ->filter()
            ->unique()
            ->values();

        if ($architectureIds->isNotEmpty()) {
            $build->architectures()->sync($architectureIds);
        }
    }

    /**
     * Apply the .spk's own INFO manifest to the Package/Version rows. This
     * is the point where GitHub-release placeholder metadata (set above,
     * before any asset was downloaded) is superseded by the DSM-authoritative
     * data - name/description fall back to the raw package identity when no
     * displayname is declared, same as SSpkS.
     */
    private function applySpkMetadata(Package $package, Version $version, SPK $spk): void
    {
        $package->update(['spk_package' => $spk->info['package']]);

        // Name/description describe the package as of its newest release;
        // re-importing an older tag must not roll them back.
        $isNewest = $package->versions()->where('upstream_version', '>', $version->upstream_version)->doesntExist();

        if ($isNewest) {
            $package->update([
                'name' => $spk->displayNames()['enu'] ?? $spk->info['package'],
                'description' => $spk->descriptions()['enu'] ?? $package->description,
            ]);
        }

        $version->update([
            'spk_version' => $spk->info['version'],
            'distributor' => $spk->info['distributor'] ?? null,
            'distributor_url' => $spk->info['distributor_url'] ?? null,
            'maintainer' => $spk->info['maintainer'] ?? null,
            'maintainer_url' => $spk->info['maintainer_url'] ?? null,
            'dependencies' => $spk->info['install_dep_packages'] ?? null,
            'conf_dependencies' => $spk->member('conf/PKG_DEPS'),
            'conflicts' => $spk->info['install_conflict_packages'] ?? null,
            'conf_conflicts' => null,
            'conf_privilege' => $spk->member('conf/privilege'),
            'conf_resource' => $spk->member('conf/resource'),
            'install_wizard' => $spk->hasMember('WIZARD_UIFILES/install_uifile'),
            'upgrade_wizard' => $spk->hasMember('WIZARD_UIFILES/upgrade_uifile'),
            'startable' => ($spk->info['startable'] ?? 'no') === 'yes',
            'license' => $spk->license,
        ]);
    }

    /**
     * Create/update the version's localised Description and DisplayName
     * records from the parsed INFO manifest. A Language row is created on
     * the fly for any locale code the .spk declares that isn't seeded yet -
     * the INFO file parsed it successfully, so it shouldn't be discarded
     * just because that locale hasn't been seen before.
     */
    private function syncDescriptions(Version $version, SPK $spk): void
    {
        foreach ($spk->descriptions() as $localeCode => $description) {
            $language = Language::firstOrCreate(['code' => $localeCode]);

            Description::updateOrCreate(
                ['version_id' => $version->id, 'language_id' => $language->id],
                ['description' => $description]
            );
        }

        foreach ($spk->displayNames() as $localeCode => $displayName) {
            $language = Language::firstOrCreate(['code' => $localeCode]);

            DisplayName::updateOrCreate(
                ['version_id' => $version->id, 'language_id' => $language->id],
                ['display_name' => $displayName]
            );
        }
    }

    /**
     * Save the icons extracted from the .spk and create/update their
     * Icon records.
     */
    private function syncIcons(Version $version, SPK $spk): void
    {
        if (empty($spk->icons)) {
            return;
        }

        $iconsDir = storage_path('app/icons');

        if (! is_dir($iconsDir)) {
            mkdir($iconsDir, 0755, true);
        }

        foreach ($spk->icons as $size => $content) {
            // PHP casts numeric array keys to int; `size` is an ENUM column and
            // MySQL reads an integer as the enum *index*, so bind it as a string.
            $size = (string) $size;

            $filename = "{$version->id}_{$size}.png";

            file_put_contents($iconsDir.'/'.$filename, $content);

            Icon::updateOrCreate(
                ['version_id' => $version->id, 'size' => $size],
                ['path' => $filename]
            );
        }
    }
}
