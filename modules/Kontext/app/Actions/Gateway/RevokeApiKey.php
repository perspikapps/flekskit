<?php

namespace Modules\Kontext\Actions\Gateway;

use Modules\Kontext\Models\ApiKey;

/**
 * Revoke an API key. The row is kept so request logs stay attributable.
 */
class RevokeApiKey
{
    public function handle(ApiKey $apiKey): ApiKey
    {
        if ($apiKey->revoked_at === null) {
            $apiKey->forceFill(['revoked_at' => now()])->save();
        }

        return $apiKey;
    }
}
