<?php

namespace Perspikapps\KlickNative\Filament;

use Filament\Actions\Action;
use Perspikapps\KlickNative\Actions\RevokeNativeDevice;
use Perspikapps\KlickNative\Enums\RevocationReason;
use Perspikapps\KlickNative\Models\NativeDevice;

/**
 * Filament action cutting a paired phone off.
 */
class RevokeDeviceAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'revokeDevice';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Sign out phone'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('The phone loses access immediately. Data not yet sent from it is lost.'))
            ->hidden(fn (?NativeDevice $record) => $record?->isRevoked() ?? true)
            ->action(fn (NativeDevice $record, RevokeNativeDevice $revoke) => $revoke->handle($record, RevocationReason::Manager))
            ->successNotificationTitle(__('Phone signed out'));
    }
}
