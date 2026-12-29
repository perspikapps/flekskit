<?php

/**
 * RegisterInstallation Action
 *
 * @description Handles the GitHub App post-installation callback:
 *                /github-app/register?installation_id=xxxxx&setup_action=install
 *
 *              Anyone can open this address with an invented installation_id, so nothing
 *              is stored unless GitHub lists the installation for one of the accounts the
 *              user connected. An installation made before connecting is stored by the
 *              signed `installation.created` webhook instead.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Exception;
use Illuminate\Contracts\Auth\Authenticatable;
use Perspikapps\LaravelGithubApp\Models\GithubAppInstallation;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class RegisterInstallation
{
    /**
     * @param  RefreshTargetInstallations  $refresh  Stores the installations GitHub confirms for an account.
     */
    public function __construct(protected RefreshTargetInstallations $refresh) {}

    /**
     * Store the installation, once GitHub confirms that the user has access to it.
     *
     * @param  int  $installationId  The GitHub installation ID from the query string.
     * @param  Authenticatable  $user  The signed-in user who came back from GitHub.
     *
     * @throws Exception When GitHub does not confirm the installation.
     */
    public function handle(int $installationId, Authenticatable $user): GithubAppInstallation
    {
        $targets = GithubTarget::where('owner_id', $user->getAuthIdentifier())->whereNotNull('access_token')->get();

        foreach ($targets as $target) {
            if (in_array($installationId, $this->refresh->handle($target), true)) {
                return GithubAppInstallation::findOrFail($installationId);
            }
        }

        throw new Exception("RegisterInstallation: GitHub does not confirm installation {$installationId} for user {$user->getAuthIdentifier()}");
    }
}
