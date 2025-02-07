<?php

namespace Modules\SynoPkgHub\Actions;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Modules\SynoPkgHub\Models\Build;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\Version;
use Modules\SynoPkgHub\Models\Architecture;
use Exception;

class ImportPackageFromGithubAction
{
    /**
     * Execute the action to import package from GitHub.
     *
     * @param string $repository
     * @param string|null $token
     * @return array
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
                    'insert_date' => now()
                ]
            );

            // Fetch the latest release from GitHub 
            $release = $this->callGithubApi($repository . '/releases/latest', $token);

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
                ]
            );

            // Process release assets as builds
            foreach ($release['assets'] as $asset) {
                $url = $asset['browser_download_url'];
                $name = $asset['name'];

                // Handle only .spk files
                if (pathinfo($name, PATHINFO_EXTENSION) !== 'spk') {
                    continue;
                }

                // Do not handle debug assets
                if (stripos($name, 'debug') !== false) {
                    continue;
                }

                // Infer the path to store the asset
                $architecture = $this->inferArchitecture($name);

                if (!$architecture) {
                    continue;
                }

                // Download the asset to storage via download_url
                Storage::disk('public')->makeDirectory("synopkg");
                Storage::disk('public')->put("synopkg/" . $name, Http::get($url)->body());

                // Get the path to the file
                $file = Storage::disk('public')->path("synopkg/" . $name);
                $md5 = md5_file($file);

                // Download the asset to storage
                Build::updateOrCreate(
                    ['version_id' => $version->id, 'checksum' => $md5],
                    [
                        'architecture_id' => $architecture->id,
                        'firmware_id' => 1, // Assuming a default firmware ID
                        'publisher_user_id' => 1, // Assuming a default user ID
                        'path' => $file,
                        'checksum' => $md5,
                        'asset_id' => $asset['id'],
                        'insert_date' => now(),
                        'active' => true,
                    ]
                );
            }

            return ['status' => 'success', 'message' => 'Latest package ' . $repository . '@' . $release['tag_name'] . ' imported successfully'];
        } catch (Exception $e) {
            return ['status' => 'error', 'message' => 'Failed to import ' . $repository . ' from GitHub: ' . $e->getMessage()];
        }
    }

    /**
     * Call the GitHub API.
     *
     * @param string $path
     * @param string|null $token
     * @return \Illuminate\Http\Client\Response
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
     * Infer the architecture from the asset name.
     *
     * @param string $name
     * @return Architecture|null
     */
    private function inferArchitecture(string $name): ?Architecture
    {
        $architectures = Architecture::all();

        foreach ($architectures as $architecture) {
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
