<?php

namespace Modules\Kontext\Filament\Support;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Modules\Kontext\Actions\Runtime\CheckRuntimeHost;
use Modules\Kontext\Actions\Runtime\RemoveRuntimeHost;
use Modules\Kontext\Exceptions\DeploymentException;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Table actions shared by the admin and tenant runtime host resources.
 */
class RuntimeHostActions
{
    public static function testConnection(): Action
    {
        return Action::make('check')
            ->label('Test connection')
            ->icon('heroicon-o-signal')
            ->action(function (RuntimeHost $record) {
                $ok = (new CheckRuntimeHost)->handle($record);
                $notification = Notification::make()->title($ok ? 'Connection works' : 'Connection failed')->body($record->last_error);
                $ok ? $notification->success()->send() : $notification->danger()->send();
            });
    }

    public static function remove(): Action
    {
        return Action::make('remove')
            ->label('Delete')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Hosts that still run deployments cannot be deleted.')
            ->action(function (RuntimeHost $record) {
                try {
                    (new RemoveRuntimeHost)->handle($record);
                    Notification::make()->title("{$record->name} deleted")->success()->send();
                } catch (DeploymentException $e) {
                    Notification::make()->title('Cannot delete host')->body($e->getMessage())->danger()->send();
                }
            });
    }
}
