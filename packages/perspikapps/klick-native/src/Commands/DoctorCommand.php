<?php

namespace Perspikapps\KlickNative\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;
use Perspikapps\KlickNative\Support\NativeRuntime;
use Perspikapps\KlickNative\Surface;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Throwable;

class DoctorCommand extends Command
{
    protected $signature = 'klick-native:doctor';

    protected $description = 'Check the mobile surface setup: surfaces, capability drivers, API, pins, outbox';

    public function handle(SurfaceRegistry $surfaces, CapabilityManager $capabilities): int
    {
        $ok = true;

        $this->components->twoColumnDetail('Surface', Surface::current()->value);
        $this->components->twoColumnDetail('Native runtime', NativeRuntime::isRunning() ? 'running' : 'not running');

        try {
            $this->components->twoColumnDetail('Mobile surfaces', $surfaces->declarations()->keys()->implode(', ') ?: '<fg=yellow>none</>');
        } catch (Throwable $e) {
            $ok = false;
            $this->components->twoColumnDetail('Mobile surfaces', '<fg=red>'.$e->getMessage().'</>');
        }

        foreach ($capabilities->status() as $status) {
            $this->components->twoColumnDetail("Capability {$status->capability}", $status->isDegraded()
                ? "<fg=yellow>{$status->driver}</> — {$status->degraded}"
                : "<fg=green>{$status->driver}</>");
        }

        $pins = (array) config('klick-native.api.pins', []);
        $this->components->twoColumnDetail('API', (string) (config('klick-native.api.base_url') ?: '<fg=yellow>not set</>'));
        $this->components->twoColumnDetail('Certificate pins', match (count($pins)) {
            0 => 'off',
            1 => '<fg=yellow>1 (add a backup pin)</>',
            default => count($pins).' pins',
        });

        if (Surface::isMobile()) {
            if (! Schema::hasTable('klick_native_outbox')) {
                $ok = false;
                $this->components->twoColumnDetail('Outbox', '<fg=red>table missing — run migrations</>');
            } else {
                $this->components->twoColumnDetail('Outbox', sprintf(
                    '%d pending, %d failed',
                    OutboxItem::query()->where('status', OutboxStatus::Pending)->count(),
                    OutboxItem::query()->where('status', OutboxStatus::Dead)->count(),
                ));
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
