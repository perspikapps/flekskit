<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use STS\FilamentImpersonate\Pages\Actions\Impersonate;

/**
 * Edit User Page for User Resource
 *
 * This page handles the editing of existing users with form validation and success handling.
 * It follows Filament's page structure conventions and extends the base EditRecord class.
 *
 * @description Page for editing existing users with proper validation and success notifications
 */
class EditUser extends EditRecord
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
        return 'Edit User';
    }

    /**
     * Get the page heading.
     */
    public function getHeading(): string
    {
        return 'Edit '.$this->record->name;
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
            ViewAction::make()
                ->label('View User')
                ->icon('heroicon-o-eye'),
            DeleteAction::make()
                ->label('Delete User')
                ->icon('heroicon-o-trash')
                ->requiresConfirmation()
                ->modalHeading('Delete User')
                ->modalDescription('Are you sure you want to delete this user? This action cannot be undone.')
                ->modalSubmitActionLabel('Yes, delete')
                ->successNotificationTitle('User deleted successfully'),
        ];
    }

    /**
     * Get the redirect URL after successful update.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Customize the success notification.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'User updated successfully';
    }

    /**
     * Mutate the form data before saving the record.
     *
     * This method allows for additional processing of form data
     * before the user record is updated in the database.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Don't update password if it's empty (keeping existing password)
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Ensure email verification is set to null if not provided
        if (empty($data['email_verified_at'])) {
            $data['email_verified_at'] = null;
        }

        // Ensure two factor confirmation is set to null if not provided
        if (empty($data['two_factor_confirmed_at'])) {
            $data['two_factor_confirmed_at'] = null;
        }

        return $data;
    }
}
