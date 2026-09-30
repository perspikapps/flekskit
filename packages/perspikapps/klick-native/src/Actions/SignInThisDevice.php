<?php

namespace Perspikapps\KlickNative\Actions;

use Illuminate\Validation\ValidationException;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\ApiClient;

/**
 * Device side of team-member sign in. Returns what the screen must ask
 * next: nothing (signed in), a second factor, or a team.
 */
class SignInThisDevice
{
    public function __construct(
        protected ApiClient $client,
        protected CapabilityManager $capabilities,
        protected StoreDeviceCredentials $store,
    ) {}

    /**
     * @param  array{email?: string, password?: string, challenge_id?: string, code?: string, recovery_code?: string, team_id?: int}  $input
     * @return array{step: string, challenge_id?: string, teams?: list<array{id: int, name: string}>}
     */
    public function handle(array $input): array
    {
        $response = $this->client->public('POST', '/native/devices/login', [
            ...$input,
            'device' => $this->capabilities->deviceInfo()->info()->toArray(),
        ]);

        $code = $response->json('error.code');

        // The 2FA challenge is a 202: check the error codes before success.
        return match (true) {
            $code === 'two_factor_required' => ['step' => 'two_factor', 'challenge_id' => (string) $response->json('error.challenge_id')],
            $code === 'team_selection_required' => ['step' => 'team', 'teams' => (array) $response->json('error.teams')],
            $response->successful() => $this->done((array) $response->json()),
            default => throw ValidationException::withMessages([
                $code === 'two_factor_invalid' ? 'code' : 'email' => $response->json('error.message') ?? $response->json('message') ?? __('Unable to sign in.'),
            ]),
        };
    }

    /**
     * @param  array<string, mixed>  $issued
     * @return array{step: 'done'}
     */
    protected function done(array $issued): array
    {
        $this->store->handle($issued);

        return ['step' => 'done'];
    }
}
