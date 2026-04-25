<?php

/**
 * LinkInstallationToTeam Listener
 *
 * @description When GitHub delivers an installation webhook, attempts to link the
 * GithubAppInstall record to the correct tenant (team) by matching the GitHub
 * installation ID to the most recently created pending install for the same app.
 */

namespace Modules\SynoPkgHub\Listeners;

use Illuminate\Support\Facades\Log;
use Perspikapps\LaravelGithubApp\Events\GithubAppInstallEvent;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstall;

class LinkInstallationToTeam
{
    /**
     * Handle the incoming GitHub App installation event.
     *
     * When the install action is "created", the webhook carries the GitHub
     * installation ID but no tenant context.  We look for an existing
     * installation record for the same app that already has a tenant_id
     * set (created by the OAuth callback) and, if found, copy the tenant_id
     * onto the new record so the team link is preserved.
     */
    public function handle(GithubAppInstallEvent $event): void
    {
        $payload = $event->payload;
        $action = $payload['action'] ?? null;

        if ($action !== 'created') {
            return;
        }

        $installationId = $payload['installation']['id'] ?? null;

        if (! $installationId) {
            return;
        }

        // The installation record was just upserted by WebhookController
        $install = GithubAppInstall::where('installation_id', $installationId)->first();

        if (! $install || $install->tenant_id !== null) {
            return;
        }

        // Find the most recently created sibling installation for the same app that already
        // has a tenant_id.  When a user installs the app via the OAuth flow, the callback
        // stores the installation with tenant_id = current_team_id.  The GitHub webhook for
        // the same install arrives shortly after and creates (or upserts) a separate record
        // keyed on the GitHub installation_id but without tenant context.  We match back to
        // the OAuth record via (app_id + tenant_id IS NOT NULL + user_id IS NOT NULL) and
        // take the most recent one in case multiple team members have performed the flow.
        $linked = GithubAppInstall::where('app_id', $install->app_id)
            ->whereNotNull('tenant_id')
            ->whereNotNull('user_id')
            ->latest('created_at')
            ->first();

        if ($linked) {
            $install->update(['tenant_id' => $linked->tenant_id]);

            Log::info('SynoPkgHub: linked GitHub installation to team', [
                'installation_id' => $installationId,
                'tenant_id' => $linked->tenant_id,
            ]);
        }
    }
}
