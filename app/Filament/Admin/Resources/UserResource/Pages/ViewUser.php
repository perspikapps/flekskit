<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use STS\FilamentImpersonate\Pages\Actions\Impersonate;

/**
 * View User Page for User Resource
 *
 * This page handles the detailed view of a single user with related information.
 * It follows Filament's page structure conventions and extends the base ViewRecord class.
 *
 * @description Page for viewing detailed user information including relationships and metadata
 */
class ViewUser extends ViewRecord
{
    /**
     * The resource associated with this page.
     */
    protected static string $resource = UserResource::class;

    /**
     * Get the page title.
     */
    public function getTitle(): string
    {
        return 'View User';
    }

    /**
     * Get the page heading.
     */
    public function getHeading(): string
    {
        return $this->record->name;
    }

    /**
     * Get the page subheading.
     */
    public function getSubheading(): ?string
    {
        return $this->record->email;
    }

    /**
     * Get the header actions for this page.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Impersonate::make()
                ->record($this->getRecord())
                ->redirectTo('/app'),
            EditAction::make()
                ->label('Edit User')
                ->icon('heroicon-o-pencil')
                ->modalHeading('Edit User')
                ->modalSubmitActionLabel('Save Changes')
                ->successNotificationTitle('User updated successfully'),
        ];
    }
}
