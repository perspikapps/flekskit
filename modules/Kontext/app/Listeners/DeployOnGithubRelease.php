<?php

namespace Modules\Kontext\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\Kontext\Actions\Runtime\CreateDeployment;
use Modules\Kontext\Enums\SourceType;
use Modules\Kontext\Enums\TriggeredBy;
use Modules\Kontext\Models\ServerSource;
use Perspikapps\LaravelGithubApp\Events\GithubReleaseEvent;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;
use Throwable;

/**
 * Deploy container servers built from a GitHub repository when a release is
 * published on it and the server opted into `auto_deploy_on_release`.
 * Pre-releases are ignored.
 */
class DeployOnGithubRelease
{
    public function handle(GithubReleaseEvent $event): void
    {
        $fullName = $event->payload['repository']['full_name'] ?? null;
        $tag = $event->payload['release']['tag_name'] ?? null;

        if ($event->action !== 'published' || ! $fullName || ! $tag || ($event->payload['release']['prerelease'] ?? false)) {
            return;
        }

        $repositoryIds = GithubRepository::where('full_name', $fullName)->pluck('id');

        ServerSource::query()
            ->where('type', SourceType::GitHub)
            ->where('auto_deploy_on_release', true)
            ->whereIn('github_repository_id', $repositoryIds)
            ->with('server')
            ->get()
            ->each(function (ServerSource $source) use ($tag, $fullName) {
                try {
                    (new CreateDeployment)->handle($source->server, TriggeredBy::Release, ref: $tag);
                } catch (Throwable $e) {
                    Log::warning('Kontext: release auto-deploy skipped', [
                        'server_id' => $source->server_id,
                        'repository' => $fullName,
                        'tag' => $tag,
                        'error' => $e->getMessage(),
                    ]);
                }
            });
    }
}
