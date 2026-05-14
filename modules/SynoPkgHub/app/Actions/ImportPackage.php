<?php

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\SynoPkgHub\Models\Architecture;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;

class ImportPackage
{
    /**
     * Execute the action to import package from GitHub.
     *
     * Iterates all .spk release assets, infers the architecture from each
     * filename, and creates one URL-only Build record per asset. If no .spk
     * assets are found the Version is marked missing.
     */
    public function execute(string $repository, ?string $token = null): array
    {
        try {
            // Fetch repository information from GitHub
            $repo_info = $this->callGithubApi($repository, $token);

            if ($repo_info->failed()) {
                return ['status' => 'error', 'message' => 'Failed to fetch repo from GitHub'];
            }

            // Create or update the package
            $package = Package::updateOrCreate(
                ['package' => $repo_info['full_name']],
                [
                    'name' => $repo_info['name'],
                    'description' => $repo_info['description'],
                    'url' => $repo_info['html_url'],
                    'insert_date' => now(),
                ]
            );

            // Fetch the latest release from GitHub
            $release = $this->callGithubApi($repository.'/releases/latest', $token);

            if ($release->failed()) {
                return ['status' => 'error', 'message' => 'Failed to fetch latest release from GitHub'];
            }

            // Create or update the version
            $version = Version::updateOrCreate(
                ['package_id' => $package->id, 'version' => $release['tag_name']],
                [
                    'upstream_version' => $release['tag_name'],
                    'changelog' => $release['body'] ?? 'No changelog provided',
                    'release_date' => $release['published_at'],
                    'insert_date' => now(),
                    'missing' => false,
                ]
            );

            // Collect all .spk assets and create one URL-only Build per asset
            $spkCount = 0;

            foreach ($release['assets'] as $asset) {
                $name = $asset['name'];

                // Handle only .spk files
                if (pathinfo($name, PATHINFO_EXTENSION) !== 'spk') {
                    continue;
                }

                // Do not handle debug assets
                if (stripos($name, 'debug') !== false) {
                    continue;
                }

                // Infer the architecture from the asset filename
                $architecture = $this->inferArchitecture($name);

                if (! $architecture) {
                    continue;
                }

                // Create or update a URL-only Build record (no file download)
                $build = Build::updateOrCreate(
                    ['version_id' => $version->id, 'asset_id' => $asset['id']],
                    [
                        'firmware_id' => 1,
                        'publisher_user_id' => 1,
                        'url' => $asset['browser_download_url'],
                        'insert_date' => now(),
                        'active' => true,
                    ]
                );

                // Attach the inferred architecture via the many-to-many relationship
                $build->architectures()->sync([$architecture->id]);

                $spkCount++;
            }

            // If the release has no .spk assets, mark the version as missing
            if ($spkCount === 0) {
                $version->update(['missing' => true]);
            }

            return ['status' => 'success', 'message' => 'Latest package '.$repository.'@'.$release['tag_name'].' imported successfully'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Failed to import '.$repository.' from GitHub: '.$e->getMessage()];
        }
    }

    /**
     * Call the GitHub API.
     *
     * @return Response
     */
    private function callGithubApi(string $path, ?string $token = null)
    {
        $url = "https://api.github.com/repos/{$path}";

        if (empty($token)) {
            return Http::get($url);
        } else {
            return Http::withToken($token)->get($url);
        }
    }

    /**
     * Infer the architecture from the asset filename using stored patterns.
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
                if (stripos($name, trim($pattern)) !== false) {
                    return $architecture;
                }
            }
        }

        return null;
    }
}
