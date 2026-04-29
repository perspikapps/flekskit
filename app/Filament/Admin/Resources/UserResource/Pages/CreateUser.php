<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create User Page for User Resource
 *
 * This page handles the creation of new users with form validation and success handling.
 * It follows Filament's page structure conventions and extends the base CreateRecord class.
 *
 * @description Page for creating new users with proper validation and success notifications
 */
class CreateUser extends CreateRecord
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
        return 'Create User';
    }

    /**
     * Get the page heading.
     */
    public function getHeading(): string
    {
        return 'Create New User';
    }

    /**
     * Get the page subheading.
     */
    public function getSubheading(): ?string
    {
        return 'Add a new user to the system';
    }

    /**
     * Get the redirect URL after successful creation.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /**
     * Customize the success notification.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'User created successfully';
    }

    /**
     * Mutate the form data before creating the record.
     *
     * This method allows for additional processing of form data
     * before the user record is created in the database.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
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
