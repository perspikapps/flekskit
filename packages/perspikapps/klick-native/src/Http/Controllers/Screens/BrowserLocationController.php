<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Capabilities\Drivers\BufferedLocationProvider;
use Perspikapps\KlickNative\Support\Fix;

/**
 * Receives navigator.geolocation fixes from the browser bridge (desktop
 * emulation / browser tests). Ignored unless a PHP-buffered provider is active.
 */
class BrowserLocationController
{
    public function __invoke(Request $request, CapabilityManager $capabilities): JsonResponse
    {
        $data = $request->validate([
            'fixes' => ['required', 'array', 'max:100'],
            'fixes.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'fixes.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'fixes.*.accuracy' => ['nullable', 'numeric', 'min:0'],
            'fixes.*.speed' => ['nullable', 'numeric'],
            'fixes.*.heading' => ['nullable', 'numeric'],
            'fixes.*.altitude' => ['nullable', 'numeric'],
            'fixes.*.timestamp' => ['required', 'numeric'],
        ]);

        $provider = $capabilities->location();

        if (! $provider instanceof BufferedLocationProvider) {
            return response()->json(['recorded' => 0]);
        }

        $recorded = collect($data['fixes'])->filter(fn (array $fix) => $provider->record(Fix::fromArray($fix)))->count();

        return response()->json(['recorded' => $recorded, 'recording' => $provider->activeStream() !== null]);
    }
}
