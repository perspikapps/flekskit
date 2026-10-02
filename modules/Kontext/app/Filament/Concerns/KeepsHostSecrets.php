<?php

namespace Modules\Kontext\Filament\Concerns;

/**
 * Runtime host credentials are encrypted and hidden from serialisation.
 * Edit forms are filled with the non-secret credentials only; secret fields
 * left blank keep their stored value, and blank values are never stored.
 */
trait KeepsHostSecrets
{
    /**
     * Credential keys whose values are never sent back to the browser.
     *
     * @var array<int, string>
     */
    public static array $secretCredentialKeys = ['api_token', 'client_key'];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillCredentialsWithoutSecrets(array $data): array
    {
        $data['credentials'] = collect($this->getRecord()->credentials ?? [])
            ->except(static::$secretCredentialKeys)
            ->all();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mergeCredentials(array $data, array $existing = []): array
    {
        $data['credentials'] = array_merge($existing, array_filter((array) ($data['credentials'] ?? []), 'filled'));

        return $data;
    }
}
