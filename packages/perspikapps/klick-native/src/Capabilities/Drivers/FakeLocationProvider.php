<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Perspikapps\KlickNative\Support\Fix;
use Perspikapps\KlickNative\Support\LocationOptions;
use PHPUnit\Framework\Assert;

/**
 * In-memory location provider for tests: push fixes, then assert.
 */
class FakeLocationProvider extends BufferedLocationProvider
{
    protected ?string $active = null;

    /** @var array<string, list<array<string, mixed>>> */
    protected array $buffers = [];

    /** @var list<LocationOptions> */
    public array $started = [];

    public bool $permissionRequested = false;

    public static function name(): string
    {
        return 'fake';
    }

    public static function isSupported(): bool
    {
        return true;
    }

    public function degradedReason(): ?string
    {
        return 'Fake location provider.';
    }

    public function start(LocationOptions $options, ?string $id = null): string
    {
        $this->started[] = $options;

        return parent::start($options, $id);
    }

    public function supportsBackground(): bool
    {
        return true;
    }

    public function requestPermission(): void
    {
        $this->permissionRequested = true;
    }

    /**
     * Feed fixes to the active stream.
     *
     * @param  list<Fix|array<string, mixed>>  $fixes
     */
    public function pushFixes(array $fixes): static
    {
        foreach ($fixes as $fix) {
            $this->record($fix instanceof Fix ? $fix : Fix::fromArray($fix));
        }

        return $this;
    }

    public function assertStarted(?callable $filter = null): void
    {
        $matching = array_filter($this->started, $filter ?? fn () => true);

        Assert::assertNotEmpty($matching, 'The location stream was not started.');
    }

    public function assertRecording(): void
    {
        Assert::assertNotNull($this->active, 'No location stream is recording.');
    }

    public function assertStopped(): void
    {
        Assert::assertNull($this->active, 'A location stream is still recording.');
    }

    protected function readActive(): ?string
    {
        return $this->active;
    }

    protected function writeActive(?string $id): void
    {
        $this->active = $id;
    }

    protected function readBuffer(string $id): ?array
    {
        return $this->buffers[$id] ?? null;
    }

    protected function writeBuffer(string $id, ?array $buffer): void
    {
        if ($buffer === null) {
            unset($this->buffers[$id]);

            return;
        }

        $this->buffers[$id] = $buffer;
    }
}
