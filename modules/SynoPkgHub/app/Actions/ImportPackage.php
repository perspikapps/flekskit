<?php

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Firmware;
use Modules\SynoPkgHub\Models\GithubRepository;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;

/**
 * ImportPackage Action
 *
 * Imports a specific GitHub release tag for a repository and creates
 * or updates the corresponding Package, Version and Build records.
 * Writes an ImportLog on success or failure.
 *
 * @package Modules\SynoPkgHub\Actions
 */
class ImportPackage
{
    /**
     * Import a specific release tag from a GitHub repository.
     *
     * @param  string  $githubPath   GitHub repository path (e.g. owner/repo) OR full URL
     * @param  string  $releaseTag   The release tag to import (e.g. v1.2.3)
     * @param  int     $teamId       The team this import is scoped to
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

        /** @var GithubRepository|null $githubRepository */
        $githubRepository = GithubRepository::where('url', $repositoryUrl)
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
     * @param  string           $githubPath
     * @param  string           $releaseTag
     * @param  int              $teamId
     * @param  GithubRepository $githubRepository
     * @return array{packages_found: int, builds_created: int, missing: bool}
     *
     * @throws Exception
     */
    private function importRelease(
        string $githubPath,
        string $releaseTag,
        int $teamId,
        GithubRepository $githubRepository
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
        $version = Version::updateOrCreate(
            ['package_id' => $package->id, 'version' => $releaseTag],
            [
                'upstream_version' => $releaseTag,
                'changelog' => $release['body'] ?? '',
                'insert_date' => now(),
                'missing' => false,
            ]
        );

        $spkCount = 0;
        $buildsCreated = 0;

        foreach ($release['assets'] ?? [] as $asset) {
            $name = $asset['name'] ?? '';

            if (! $this->isValidSpkAsset($name)) {
                continue;
            }

            $spkCount++;

            $architecture = $this->inferArchitecture($name);

            if (! $architecture) {
                continue;
            }

            $firmware = $this->inferFirmware($name);

            $downloadUrl = $asset['browser_download_url'];
            $assetId = (string) $asset['id'];

            // Try to find existing build by asset_id first, then by url to avoid duplicates
            $existing = Build::where('version_id', $version->id)
                ->where(function ($q) use ($assetId, $downloadUrl) {
                    $q->where('asset_id', $assetId)
                        ->orWhere('url', $downloadUrl);
                })
                ->first();

            $buildData = [
                'asset_id' => $assetId,
                'url' => $downloadUrl,
                'checksum' => null,
                'firmware_id' => $firmware?->id ?? Firmware::orderBy('id')->value('id'),
                'insert_date' => now(),
                'active' => true,
            ];

            if ($existing) {
                $existing->update($buildData);
            } else {
                Build::create(array_merge($buildData, ['version_id' => $version->id]));
                $buildsCreated++;
            }

            // Associate the architecture via the pivot table
            $build = $existing ?? Build::where('version_id', $version->id)
                ->where('asset_id', $assetId)
                ->first();

            if ($build) {
                $build->architectures()->syncWithoutDetaching([$architecture->id]);
            }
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
     */
    private function isValidSpkAsset(string $name): bool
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
     * Infer the architecture from a .spk filename using the patterns column.
     *
     * Returns null when no architecture matches.
     */
    private function inferArchitecture(string $name): ?Architecture
    {
        $architectures = Architecture::all();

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
     * Infer the target firmware from a .spk filename.
     *
     * Tokenises the filename on `-`, `.` and `_`, then checks each token
     * against firmware version and type values (case-insensitive).
     * Falls back to the firmware with the lowest id when nothing matches.
     */
    private function inferFirmware(string $name): ?Firmware
    {
        $tokens = preg_split('/[-._]/', strtolower(pathinfo($name, PATHINFO_FILENAME)));

        $firmwares = Firmware::all();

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

        return Firmware::orderBy('id')->first();
    }
}

