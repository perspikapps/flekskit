<?php

namespace Perspikapps\KlickNative\Support;

use Carbon\CarbonInterface;

/**
 * Password accepted; a second factor is required to finish signing in.
 */
final readonly class TwoFactorChallenge
{
    public function __construct(
        public string $id,
        public CarbonInterface $expiresAt,
    ) {}

    /**
     * @return array{error: array{code: string, message: string, challenge_id: string, expires_at: string}}
     */
    public function toArray(): array
    {
        return ['error' => [
            'code' => 'two_factor_required',
            'message' => 'Enter the code from your authenticator app.',
            'challenge_id' => $this->id,
            'expires_at' => $this->expiresAt->toIso8601ZuluString(),
        ]];
    }
}
