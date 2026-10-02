<?php

namespace Modules\Kontext\Actions\Gateway;

use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Modules\Kontext\Models\ApiKey;
use Modules\Kontext\Models\McpServer;

/**
 * Issue a bearer API key. The plaintext is returned once and never stored.
 */
class IssueApiKey
{
    /**
     * @return array{apiKey: ApiKey, plainToken: string}
     */
    public function handle(
        int $teamId,
        string $name,
        ?McpServer $server = null,
        ?int $userId = null,
        ?int $monthlyQuota = null,
        ?Carbon $expiresAt = null,
    ): array {
        if ($server && $server->team_id !== $teamId) {
            throw new InvalidArgumentException('An API key can only be scoped to a server of its own team.');
        }

        $plainToken = ApiKey::generateToken();

        $apiKey = ApiKey::create([
            'team_id' => $teamId,
            'server_id' => $server?->id,
            'user_id' => $userId,
            'name' => $name,
            'prefix' => substr($plainToken, 0, 10),
            'token_hash' => ApiKey::hashToken($plainToken),
            'monthly_quota' => $monthlyQuota,
            'expires_at' => $expiresAt,
        ]);

        return ['apiKey' => $apiKey, 'plainToken' => $plainToken];
    }
}
