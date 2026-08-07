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
     * @return array{token: CatalogToken, plainToken: string}
     */
    public function handle(int $teamId, int $userId, string $name): array
    {
        $plainToken = CatalogToken::generateToken();

        $token = CatalogToken::create([
            'team_id' => $teamId,
            'user_id' => $userId,
            'name' => $name,
            'token_hash' => CatalogToken::hashToken($plainToken),
        ]);

        return ['token' => $token, 'plainToken' => $plainToken];
    }
}
