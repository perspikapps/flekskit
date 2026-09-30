<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\View\View;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * About this phone: capability drivers, outbox health, versions.
 */
class DiagnosticsController
{
    public function __invoke(CapabilityManager $capabilities): View
    {
        return view('klick-native::screens.diagnostics', [
            'capabilities' => $capabilities->status(),
            'device' => $capabilities->deviceInfo()->info(),
            'outbox' => [
                'pending' => OutboxItem::query()->where('status', OutboxStatus::Pending)->count(),
                'dead' => OutboxItem::query()->where('status', OutboxStatus::Dead)->count(),
                'oldest' => OutboxItem::query()->where('status', OutboxStatus::Pending)->min('created_at'),
            ],
        ]);
    }
}
