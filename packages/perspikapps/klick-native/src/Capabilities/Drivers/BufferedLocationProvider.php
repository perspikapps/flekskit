<?php

namespace Perspikapps\KlickNative\Capabilities\Drivers;

use Illuminate\Support\Str;
use Perspikapps\KlickNative\Capabilities\Contracts\LocationProvider;
use Perspikapps\KlickNative\Support\DrainResult;
use Perspikapps\KlickNative\Support\Fix;
use Perspikapps\KlickNative\Support\LocationOptions;

/**
 * Location provider keeping its buffer in PHP, with the same
 * drain → persist → trim semantics as the native background watch
 * (cursor = number of fixes already consumed since the last trim).
 */
abstract class BufferedLocationProvider implements LocationProvider
{
    public function start(LocationOptions $options, ?string $id = null): string
    {
        $id ??= (string) Str::uuid();

        $this->writeActive($id);

        if ($this->readBuffer($id) === null) {
            $this->writeBuffer($id, []);
        }

        return $id;
    }

    public function stop(string $id, bool $clearBuffer = false): void
    {
        if ($this->readActive() === $id) {
            $this->writeActive(null);
        }

        if ($clearBuffer) {
            $this->writeBuffer($id, null);
        }
    }

    public function activeStream(): ?string
    {
        return $this->readActive();
    }

    /**
     * Append a fix to the active stream (no-op when nothing is recording).
     */
    public function record(Fix $fix): bool
    {
        $id = $this->readActive();

        if ($id === null) {
            return false;
        }

        $buffer = $this->readBuffer($id) ?? [];
        $buffer[] = $fix->toArray();
        $this->writeBuffer($id, $buffer);

        return true;
    }

    public function drain(string $id, int $cursor = 0): DrainResult
    {
        $buffer = $this->readBuffer($id) ?? [];

        return new DrainResult(
            array_map(Fix::fromArray(...), array_values(array_slice($buffer, $cursor))),
            count($buffer),
        );
    }

    public function trim(string $id, int $upTo): void
    {
        $buffer = $this->readBuffer($id) ?? [];

        $this->writeBuffer($id, array_values(array_slice($buffer, $upTo)));
    }

    public function requestPermission(): void {}

    abstract protected function readActive(): ?string;

    abstract protected function writeActive(?string $id): void;

    /**
     * @return list<array<string, mixed>>|null
     */
    abstract protected function readBuffer(string $id): ?array;

    /**
     * @param  list<array<string, mixed>>|null  $buffer
     */
    abstract protected function writeBuffer(string $id, ?array $buffer): void;
}
