<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Filesystem\Filesystem;
use Perspikapps\KlickNative\Capabilities\Contracts\SecureStore;

/**
 * Fallback outside the native runtime: an encrypted JSON file under
 * storage/app/private. The key is the app key of the bundle, so this is
 * only as strong as the file system isolation of the device.
 */
class EncryptedFileSecureStore implements SecureStore
{
    public function __construct(
        protected Filesystem $files,
        protected Encrypter $encrypter,
    ) {}

    public static function name(): string
    {
        return 'file';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return 'Secrets are encrypted with the bundle key instead of the OS keystore.';
    }

    public function get(string $key): ?string
    {
        return $this->read()[$key] ?? null;
    }

    public function put(string $key, string $value): bool
    {
        $data = $this->read();
        $data[$key] = $value;

        return $this->write($data);
    }

    public function forget(string $key): bool
    {
        $data = $this->read();
        unset($data[$key]);

        return $this->write($data);
    }

    protected function path(): string
    {
        return storage_path('app/private/klick-native/secure-store');
    }

    /**
     * @return array<string, string>
     */
    protected function read(): array
    {
        if (! $this->files->exists($this->path())) {
            return [];
        }

        try {
            return (array) json_decode($this->encrypter->decryptString($this->files->get($this->path())), true);
        } catch (DecryptException) {
            return [];
        }
    }

    /**
     * @param  array<string, string>  $data
     */
    protected function write(array $data): bool
    {
        $this->files->ensureDirectoryExists(dirname($this->path()), 0700);

        return $this->files->put($this->path(), $this->encrypter->encryptString(json_encode($data, JSON_THROW_ON_ERROR)), lock: true) !== false;
    }
}
