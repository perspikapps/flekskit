<?php

/**
 * InstallationEventListener
 *
 * @description Listener that synchronises GitHub App installations when installation events arrive.
 */

namespace Perspikapps\LaravelGithubApp\Listeners;

use Illuminate\Support\Facades\Date;
use Perspikapps\LaravelGithubApp\Events\InstallEvent;

class InstallationEventListener
{
    /**
     * Handle the installation event.
     */
    public function handle(InstallEvent $event): void
    {
        $payload = $event->payload;
        $action = $payload['action'] ?? null;

        if (! $action || ! isset($payload['installation']['id'])) {
            return;
        }

        $app = $event->app;
        $installationId = (int) $payload['installation']['id'];

        // Get the target type (user or organization)
        $targetType = isset($payload['installation']['account']['type'])
            ? strtolower($payload['installation']['account']['type'])
            : 'user';

        // Get the target ID (GitHub ID)
        $targetId = $payload['installation']['account']['id'] ?? null;

        switch ($action) {
            case 'created':
                $app->installations()->updateOrCreate(
                    ['id' => $installationId],
                    [
                        'app_id' => $app->id,
                        'target_type' => $targetType,
                        'target_id' => $targetId,
                        'status' => 'active',
                        'installed_at' => Date::now(),
                    ]
                );
                break;

            case 'deleted':
                $app->installations()
                    ->where('id', $installationId)
                    ->update([
                        'status' => 'uninstalled',
                        'uninstalled_at' => Date::now(),
                    ]);
                break;

            case 'suspend':
                $app->installations()
                    ->where('id', $installationId)
                    ->update(['status' => 'suspended']);
                break;

            case 'unsuspend':
                $app->installations()
                    ->where('id', $installationId)
                    ->update(['status' => 'active']);
                break;
        }
    }
}
