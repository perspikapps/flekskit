<?php

namespace Perspikapps\FilamentFlyio\Widgets;

use Filament\Notifications\Notification;
use Filament\Widgets\TableWidget;
use Perspikapps\LaravelFlyio\Client\FlyClient;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Base for the live tables of one Fly app (control panel). Rows come from
 * the Fly API, not the database; API failures become danger notifications.
 */
abstract class FlyAppTableWidget extends TableWidget
{
    public int $accountId;

    public string $app;

    protected int|string|array $columnSpan = 'full';

    protected ?FlyAccount $cachedAccount = null;

    public function account(): FlyAccount
    {
        return $this->cachedAccount ??= FlyAccount::findOrFail($this->accountId);
    }

    public function client(): FlyClient
    {
        return $this->account()->client();
    }

    /**
     * Run an API call, notifying (instead of throwing) on failure.
     *
     * @template T
     *
     * @param  callable(): T  $call
     * @param  T  $default
     * @return T
     */
    protected function safely(callable $call, mixed $default = null, ?string $success = null): mixed
    {
        try {
            $result = $call();

            if ($success !== null) {
                Notification::make()->title($success)->success()->send();
            }

            return $result;
        } catch (FlyException $e) {
            Notification::make()->title('Fly.io request failed')->body($e->getMessage())->danger()->send();

            return $default;
        }
    }

    /**
     * Run a mutating API call, then refresh the rows.
     */
    protected function mutate(callable $call, string $success): void
    {
        $this->safely($call, success: $success);
        $this->resetTable();
    }

    /**
     * Key a list of API rows for Filament's custom-data tables.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, array<string, mixed>>
     */
    protected static function keyBy(array $rows, string $key): array
    {
        return collect($rows)->keyBy(fn (array $row) => (string) ($row[$key] ?? ''))->all();
    }
}
