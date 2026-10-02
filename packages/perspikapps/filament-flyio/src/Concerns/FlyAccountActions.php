<?php

namespace Perspikapps\FilamentFlyio\Concerns;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Perspikapps\LaravelFlyio\Actions\CheckFlyAccount;
use Perspikapps\LaravelFlyio\Actions\DeleteFlyAccount;
use Perspikapps\LaravelFlyio\Exceptions\FlyException;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Account actions shared by the admin resource and the tenant token page.
 */
class FlyAccountActions
{
    public static function testConnection(?callable $account = null): Action
    {
        return Action::make('testConnection')
            ->label('Test connection')
            ->icon('heroicon-o-signal')
            ->color('gray')
            ->action(function (?FlyAccount $record = null) use ($account) {
                $record ??= $account ? $account() : null;
                $ok = (new CheckFlyAccount)->handle($record);
                $notification = Notification::make()->title($ok ? 'Connection works' : 'Connection failed')->body($record->last_error);
                $ok ? $notification->success()->send() : $notification->danger()->send();
            });
    }

    public static function delete(?callable $account = null, ?callable $after = null): Action
    {
        return Action::make('deleteAccount')
            ->label('Delete')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Accounts still used by the application cannot be deleted.')
            ->action(function (?FlyAccount $record = null) use ($account, $after) {
                $record ??= $account ? $account() : null;

                try {
                    (new DeleteFlyAccount)->handle($record);
                    Notification::make()->title("{$record->name} deleted")->success()->send();
                    $after && $after();
                } catch (FlyException $e) {
                    Notification::make()->title('Cannot delete account')->body($e->getMessage())->danger()->send();
                }
            });
    }
}
