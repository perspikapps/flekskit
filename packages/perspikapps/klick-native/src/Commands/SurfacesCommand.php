<?php

namespace Perspikapps\KlickNative\Commands;

use Illuminate\Console\Command;
use Perspikapps\KlickNative\Enums\Capability;
use Perspikapps\KlickNative\Support\NativeTab;
use Perspikapps\KlickNative\Surfaces\SurfaceDeclaration;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Throwable;

class SurfacesCommand extends Command
{
    protected $signature = 'klick-native:surfaces';

    protected $description = 'List (and validate) the mobile surfaces declared by enabled modules';

    public function handle(SurfaceRegistry $surfaces): int
    {
        try {
            $declarations = $surfaces->declarations();
        } catch (Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if ($declarations->isEmpty()) {
            $this->components->warn('No enabled module declares a mobile surface.');

            return self::SUCCESS;
        }

        $this->table(['Surface', 'Module', 'Home', 'Tabs', 'Required', 'Optional'], $declarations->map(fn (SurfaceDeclaration $d) => [
            $d->surface->id(),
            $d->module ?? '(package)',
            $d->surface->homeRoute(),
            collect($d->surface->tabs())->map(fn (NativeTab $t) => "{$t->key} ({$t->kind->value})")->implode(', '),
            collect($d->surface->requiredCapabilities())->map(fn (Capability $c) => $c->value)->implode(', '),
            collect($d->surface->optionalCapabilities())->map(fn (Capability $c) => $c->value)->implode(', '),
        ])->values()->all());

        return self::SUCCESS;
    }
}
