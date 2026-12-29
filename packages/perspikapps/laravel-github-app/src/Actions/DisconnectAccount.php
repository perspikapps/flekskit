<?php

/**
 * DisconnectAccount
 *
 * @description Disconnects a personal GitHub account: revokes the person's authorisation on
 *              GitHub, erases the stored tokens and takes the account, with the organisations
 *              it brought, away from every screen of the tenant.
 *
 *              The app stays installed on GitHub, and its installations and repositories stay
 *              recorded, so what already runs keeps running. Connecting again restores all.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;
use RuntimeException;

class DisconnectAccount
{
    /**
     * Disconnect the account. Callers check the `disconnect` ability first.
     *
     * @param  GithubTarget  $target  The personal account to disconnect.
     *
     * @throws InvalidArgumentException When the target is an organisation, which follows a person's account.
     * @throws RuntimeException When GitHub does not revoke the access; nothing is changed then.
     */
    public function handle(GithubTarget $target): void
    {
        if ($target->github_target_type === 'organization') {
            throw new InvalidArgumentException('DisconnectAccount: an organisation follows the account that brought it');
        }

        if ($target->access_token) {
            $this->revoke($target);
        }

        $nobody = ['owner_id' => null, 'tenant_type' => null, 'tenant_id' => null];

        DB::transaction(function () use ($target, $nobody) {
            $target->organizations()->update($nobody);
            $target->update([...$nobody, 'access_token' => null, 'refresh_token' => null, 'token_expires_at' => null]);
        });
    }

    /**
     * Revoke the person's authorisation, which deletes all their tokens for this app.
     */
    protected function revoke(GithubTarget $target): void
    {
        $response = Http::withBasicAuth($target->app->client_id, (string) $target->app->getClientSecretDecrypted())
            ->withHeaders(['Accept' => 'application/vnd.github+json'])
            ->timeout(10)
            ->delete("https://api.github.com/applications/{$target->app->client_id}/grant", ['access_token' => $target->access_token]);

        // 404 and 422: GitHub no longer knows the token, because it expired or was revoked there.
        if (! $response->successful() && ! in_array($response->status(), [404, 422], true)) {
            throw new RuntimeException("DisconnectAccount: GitHub did not revoke the access (HTTP {$response->status()})");
        }
    }
}
