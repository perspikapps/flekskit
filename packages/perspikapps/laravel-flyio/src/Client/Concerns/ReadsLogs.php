<?php

namespace Perspikapps\LaravelFlyio\Client\Concerns;

use Illuminate\Support\Facades\Http;
use Perspikapps\LaravelFlyio\Client\FlyClient;

/**
 * @mixin FlyClient
 */
trait ReadsLogs
{
    /**
     * Recent log lines of an app, optionally for one machine. Best effort:
     * an empty string when logs are unavailable.
     */
    public function logs(string $app, ?string $machineId = null): string
    {
        $response = $this->authorized(Http::acceptJson()->timeout(15))
            ->get(rtrim(config('flyio.api.logs', self::LOGS_URL), '/')."/apps/{$app}/logs", array_filter(['instance' => $machineId]));

        if ($response->failed()) {
            return '';
        }

        return collect($response->json('data') ?? [])
            ->map(fn (array $entry) => trim(($entry['attributes']['timestamp'] ?? '').' '.($entry['attributes']['message'] ?? '')))
            ->implode("\n");
    }
}
