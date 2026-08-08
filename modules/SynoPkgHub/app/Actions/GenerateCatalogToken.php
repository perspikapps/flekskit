<?php

namespace Modules\SynoPkgHub\Actions;

use Modules\SynoPkgHub\Models\CatalogToken;

/**
 * GenerateCatalogToken Action
 *
 * Creates a new catalog access token for a team. Only the token's SHA-256
 * hash is persisted; the plaintext is returned once for the caller to show
 * the user immediately.
 */
class GenerateCatalogToken
{
    /**
     * @param  int|null  $userId  Null for tokens generated outside a user
     *                            session (e.g. the CLI or a seeder).
     * @param  string|null  $forceToken  Use this exact plaintext value instead
     *                                   of generating a random one - e.g. for
     *                                   a stable, memorable dev/seed token.
     * @return array{token: CatalogToken, plainToken: string}
     */
    public function handle(int $teamId, ?int $userId, string $name, ?string $forceToken = null): array
    {
        $plainToken = $forceToken ?? CatalogToken::generateToken();

        $token = CatalogToken::create([
            'team_id' => $teamId,
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => CatalogToken::hashToken($plainToken),
        ]);

        return ['token' => $token, 'plainToken' => $plainToken];
    }
}
