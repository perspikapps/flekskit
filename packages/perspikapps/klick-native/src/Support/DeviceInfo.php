<?php

namespace Perspikapps\KlickNative\Support;

use Perspikapps\KlickNative\Enums\Platform;

/**
 * What a device tells the server about itself when it enrolls or logs in.
 */
final readonly class DeviceInfo
{
    public function __construct(
        public string $uuid,
        public Platform $platform,
        public ?string $osVersion = null,
        public ?string $appVersion = null,
        public ?string $model = null,
        public ?string $name = null,
        public ?string $locale = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            uuid: (string) $data['uuid'],
            platform: Platform::from((string) $data['platform']),
            osVersion: $data['os_version'] ?? null,
            appVersion: $data['app_version'] ?? null,
            model: $data['model'] ?? null,
            name: $data['name'] ?? null,
            locale: $data['locale'] ?? null,
        );
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'platform' => $this->platform->value,
            'os_version' => $this->osVersion,
            'app_version' => $this->appVersion,
            'model' => $this->model,
            'name' => $this->name,
            'locale' => $this->locale,
        ];
    }
}
