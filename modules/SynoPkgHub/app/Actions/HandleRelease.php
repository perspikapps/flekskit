<?php

/**
 * HandleGithubRelease Action
 *
 * @description Handles a GitHub release webhook, retrieves SPK, and stores release info.
 */

namespace Modules\SynoPkgHub\Actions;

use Exception;
use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Models\GithubRelease;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

class HandleRelease
{
    /**
     * Handle the action.
     *
     * @throws Exception
     */
    public function handle(GithubRepository $project, array $releaseData): GithubRelease
    {
        try {
            // Example: retrieve SPK URL from release assets
            $spkUrl = $this->findSpkUrl($releaseData['assets'] ?? []);

            return GithubRelease::create([
                'repository_id' => $project->id,
                'release_tag' => $releaseData['tag_name'],
                'release_url' => $releaseData['html_url'],
                'metadata' => ['spk_url' => $spkUrl],
            ]);
        } catch (Exception $e) {
            Log::error('Failed to handle GithubRelease', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Find SPK URL in release assets.
     */
    protected function findSpkUrl(array $assets): ?string
    {
        foreach ($assets as $asset) {
            if (isset($asset['browser_download_url']) && str_ends_with($asset['name'], '.spk')) {
                return $asset['browser_download_url'];
            }
        }

        return null;
    }
}
