<?php

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Enums\ImportLogType;
use Modules\SynoPkgHub\Enums\ImportStatus;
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
 * ImportPackage Action ("Import Packages" phase)
 *
 * Imports a specific GitHub release tag for a repository: creates/updates
 * the Package and Version rows, then downloads its .spk asset(s), extracts
 * their INFO manifest, and populates the Build/Architecture/etc rows that
 * make up the catalog. Writes an ImportLog (type=import_package) on success
 * or failure. Distinct from SyncRepositoryReleases, which only reads GitHub
 * to discover which release tags are new - no files are downloaded there.
 */
class ImportPackage
{
    /**
     * Import a specific release tag from a GitHub repository.
     *
     * @param  string  $githubPath  GitHub repository path (e.g. owner/repo) OR full URL
     * @param  string  $releaseTag  The release tag to import (e.g. v1.2.3)
     * @param  int  $teamId  The team this import is scoped to
     * @param  string  $triggeredBy  Who/what triggered the import (webhook|manual|command)
     * @return array{packages_found: int, builds_created: int, missing: bool}
     *
     * @throws Exception
     */
    public function handle(
        string $githubPath,
        string $releaseTag,
        int $teamId,
        string $triggeredBy = 'command'
    ): array {
        // Normalise: accept full URL or owner/repo path
        $githubPath = $this->normaliseGithubPath($githubPath);
        $repositoryUrl = "https://github.com/{$githubPath}";

        /** @var PackageGitRepository|null $githubRepository */
        $githubRepository = PackageGitRepository::where('url', $repositoryUrl)
            ->where('team_id', $teamId)
            ->first();

        if (! $githubRepository) {
            throw new Exception("No GithubRepository record found for URL {$repositoryUrl} and team {$teamId}.");
        }

        try {
            $result = $this->importRelease($githubPath, $releaseTag, $teamId, $githubRepository);

            ImportLog::create([
                'github_repository_id' => $githubRepository->id,
                'team_id' => $teamId,
                'release_tag' => $releaseTag,
                'triggered_by' => $triggeredBy,
                'type' => ImportLogType::ImportPackage,
                'status' => ImportStatus::Successful,
                'packages_found' => $result['packages_found'],
                'builds_created' => $result['builds_created'],
                'missing_flag' => $result['missing'],
                'error_message' => null,
            ]);

            return $result;
        } catch (Exception $e) {
            ImportLog::create([
                'github_repository_id' => $githubRepository->id,
                'team_id' => $teamId,
                'release_tag' => $releaseTag,
                'triggered_by' => $triggeredBy,
                'type' => ImportLogType::ImportPackage,
                'status' => ImportStatus::Failed,
                'packages_found' => 0,
                'builds_created' => 0,
                'missing_flag' => true,
                'error_message' => $e->getMessage(),
            ]);

            Log::error('SynoPkgHub: ImportPackage failed', [
                'github_path' => $githubPath,
                'release_tag' => $releaseTag,
                'team_id' => $teamId,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Perform the actual release import and return statistics.
     *
     * @return array{packages_found: int, builds_created: int, missing: bool}
     *
     * @throws Exception
     */
    private function importRelease(
        string $githubPath,
        string $releaseTag,
        int $teamId,
        PackageGitRepository $githubRepository
    ): array {
        $releaseResponse = Http::withHeaders(['Accept' => 'application/vnd.github+json'])
            ->get("https://api.github.com/repos/{$githubPath}/releases/tags/{$releaseTag}");

        if ($releaseResponse->failed()) {
            throw new Exception("Failed to fetch release {$releaseTag} from GitHub for {$githubPath}: HTTP {$releaseResponse->status()}");
        }

        $release = $releaseResponse->json();

        // Create or update the package
        $package = Package::updateOrCreate(
            ['package' => $githubPath, 'github_repository_id' => $githubRepository->id],
            [
                'name' => $release['name'] ?? basename($githubPath),
                'url' => "https://github.com/{$githubPath}",
                'description' => $release['body'] ?? null,
            ]
        );

        // Create or update the version for this tag
        $spkDownloadUrl = $this->findSpkDownloadUrl($release['assets'] ?? []);

        $version = Version::updateOrCreate(
            ['package_id' => $package->id, 'version' => $releaseTag],
            [
                'upstream_version' => $releaseTag,
                'changelog' => $release['body'] ?? '',
                'insert_date' => now(),
                'missing' => false,
                'spk_download_url' => $spkDownloadUrl,
            ]
        );

        $spkCount = 0;
        $buildsCreated = 0;

        // Pre-load architectures and default firmware to avoid repeated queries in the asset loop
        $architectures = Architecture::all();
        $firmwares = Firmware::all();
        $defaultFirmwareId = $firmwares->sortBy('id')->first()?->id;

        foreach ($release['assets'] ?? [] as $asset) {
            $name = $asset['name'] ?? '';

            if (! self::isValidSpkAsset($name)) {
                continue;
            }

            $spkCount++;

            // An spk asset whose filename matches no known architecture is
            // still imported - architecture is metadata about the build, not
            // a reason to throw the whole build (and its INFO data) away.
            $architecture = $this->inferArchitectureFromCollection($name, $architectures);

            if (! $architecture) {
                Log::warning('SynoPkgHub: could not infer architecture from spk filename, importing without one', [
                    'asset_name' => $name,
                ]);
            }

            $firmware = $this->inferFirmwareFromCollection($name, $firmwares);

            $downloadUrl = $asset['browser_download_url'];
            $assetId = (string) $asset['id'];

            // Try to find existing build by asset_id first, then by url to avoid duplicates
            $existing = Build::where('version_id', $version->id)
                ->where('asset_id', $assetId)
                ->first()
                ?? Build::where('version_id', $version->id)
                    ->where('url', $downloadUrl)
                    ->first();

            $buildData = [
                'asset_id' => $assetId,
                'url' => $downloadUrl,
                'checksum' => null,
                'firmware_id' => $firmware?->id ?? $defaultFirmwareId,
                'insert_date' => now(),
                'active' => true,
            ];

            if ($existing) {
                $existing->update($buildData);
                $build = $existing;
            } else {
                $build = Build::create(array_merge($buildData, ['version_id' => $version->id]));
                $buildsCreated++;
            }

            // Associate the architecture via the pivot table, when resolved
            if ($architecture) {
                $build->architectures()->syncWithoutDetaching([$architecture->id]);
            }

            // Best-effort: download the .spk and extract its real metadata.
            // A corrupt or unreachable asset must not fail the whole import.
            $this->extractSpkMetadata($package, $build, $version, $downloadUrl);
        }

        // Mark version as missing when no .spk assets were found
        if ($spkCount === 0) {
            $version->update(['missing' => true]);
        }

        return [
            'packages_found' => $spkCount,
            'builds_created' => $buildsCreated,
            'missing' => $spkCount === 0,
        ];
    }

    /**
     * Determine whether a release asset filename is a valid (non-debug) .spk file.
     *
     * Public so SyncRepositoryReleases can count spk assets in a release
     * during discovery without re-deriving this rule.
     */
    public static function isValidSpkAsset(string $name): bool
    {
        if (pathinfo($name, PATHINFO_EXTENSION) !== 'spk') {
            return false;
        }

        if (str_contains(strtolower($name), 'debug')) {
            return false;
        }

        return true;
    }

    /**
     * Find the first non-debug SPK asset download URL from a GitHub release.
     */
    private function findSpkDownloadUrl(array $assets): ?string
    {
        foreach ($assets as $asset) {
            $name = $asset['name'] ?? '';

            if (! self::isValidSpkAsset($name)) {
                continue;
            }

            return $asset['browser_download_url'] ?? null;
        }

        return null;
    }

    /**
     * Normalise a github path or full URL to "owner/repo" format.
     */
    private function normaliseGithubPath(string $path): string
    {
        if (str_starts_with($path, 'https://github.com/')) {
            return ltrim(str_replace('https://github.com/', '', rtrim($path, '/')), '/');
        }

        return $path;
    }

    /**
     * Infer the architecture from a .spk filename using a pre-loaded collection.
     *
     * Returns null when no architecture matches.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Architecture>  $architectures
     */
    private function inferArchitectureFromCollection(string $name, Collection $architectures): ?Architecture
    {
        foreach ($architectures as $architecture) {
            if (empty($architecture->patterns)) {
                continue;
            }

            $patterns = explode(',', $architecture->patterns);

            foreach ($patterns as $pattern) {
                $trimmed = trim($pattern);

                if ($trimmed !== '' && stripos($name, $trimmed) !== false) {
                    return $architecture;
                }
            }
        }

        return null;
    }

    /**
     * Infer the architecture from a .spk filename using the patterns column.
     *
     * Returns null when no architecture matches.
     */
    private function inferArchitecture(string $name): ?Architecture
    {
        return $this->inferArchitectureFromCollection($name, Architecture::all());
    }

    /**
     * Infer the target firmware from a .spk filename using a pre-loaded collection.
     *
     * Tokenises the filename on `-`, `.` and `_`, then checks each token
     * against firmware version and type values (case-insensitive).
     * Falls back to the firmware with the lowest id when nothing matches.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, Firmware>  $firmwares
     */
    private function inferFirmwareFromCollection(string $name, Collection $firmwares): ?Firmware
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
     * Infer the target firmware from a .spk filename.
     *
     * Tokenises the filename on `-`, `.` and `_`, then checks each token
     * against firmware version and type values (case-insensitive).
     * Falls back to the firmware with the lowest id when nothing matches.
     */
    private function inferFirmware(string $name): ?Firmware
    {
        return $this->inferFirmwareFromCollection($name, Firmware::all());
    }

    /**
     * Download a build's .spk asset and extract real metadata from its
     * INFO manifest, populating the Build/Version columns and the
     * Description/DisplayName/Icon records derived from it.
     *
     * Failures are logged and swallowed: a single unreachable or corrupt
     * .spk asset must not abort the rest of the release import.
     */
    private function extractSpkMetadata(Package $package, Build $build, Version $version, string $downloadUrl): void
    {
        // PharData requires a recognised file extension even with an
        // explicit format hint, so tempnam()'s extension-less name won't do.
        $tmpFile = sys_get_temp_dir().'/synopkg_spk_'.bin2hex(random_bytes(8)).'.spk';

        try {
            $response = Http::sink($tmpFile)->get($downloadUrl);

            if ($response->failed() || filesize($tmpFile) === 0) {
                return;
            }

            $spk = new SPK($tmpFile);

            $filename = "{$build->id}.spk";
            $spkDir = storage_path('app/spk');

            if (! is_dir($spkDir)) {
                mkdir($spkDir, 0755, true);
            }

            copy($tmpFile, $spkDir.'/'.$filename);

            $build->update([
                'path' => $filename,
                'checksum' => md5_file($tmpFile),
                'size' => filesize($tmpFile),
                'extract_size' => isset($spk->info['extractsize']) ? (int) $spk->info['extractsize'] : null,
            ]);

            // The .spk's own INFO is the only source DSM trusts for package
            // identity/version (see Package/Version docblocks) - SPK::parseSPK
            // already guarantees both keys are present. name/description are
            // GitHub-release placeholders (set in importRelease()) until a
            // build is actually parsed; once it is, the .spk's own enu
            // displayname/description are what DSM itself shows, so they
            // take over - falling back to the raw package identity when no
            // displayname is declared, same as SSpkS (github.com/jdel/sspks).
            $package->update([
                'spk_package' => $spk->info['package'],
                'name' => $spk->displayNames()['enu'] ?? $spk->info['package'],
                'description' => $spk->descriptions()['enu'] ?? $package->description,
            ]);

            $this->syncArchitectures($build, $spk);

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

            $this->syncDescriptions($version, $spk);
            $this->syncIcons($version, $spk);
        } catch (Throwable $e) {
            Log::warning('SynoPkgHub: failed to extract .spk metadata', [
                'build_id' => $build->id,
                'download_url' => $downloadUrl,
                'error' => $e->getMessage(),
            ]);
        } finally {
            if (file_exists($tmpFile)) {
                unlink($tmpFile);
            }
        }
    }

    /**
     * Replace the build's architecture associations with the ones declared
     * by the .spk's own INFO `arch` key - a space-separated list of DSM
     * architecture codes, or "noarch" - which is the authoritative source
     * SSpkS (github.com/jdel/sspks) itself reads rather than guessing from
     * the asset filename. Left untouched when the key is absent or none of
     * its codes match a known Architecture row, so the best-effort filename
     * guess made earlier in the import isn't wiped out by an .spk this app
     * can't fully interpret.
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
