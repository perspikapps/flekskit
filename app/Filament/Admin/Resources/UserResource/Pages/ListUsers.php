<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List Users Page for User Resource
 *
 * This page handles the listing of users with filtering, searching, and bulk actions.
 * It follows Filament's page structure conventions and extends the base ListRecords class.
 *
 * @description Page for displaying a paginated list of users with advanced filtering capabilities
 */
class ListUsers extends ListRecords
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
        return 'Users';
    }

    /**
     * Get the page heading.
     */
    public function getHeading(): string
    {
        return 'Manage Users';
    }

    /**
     * Get the page subheading.
     */
    public function getSubheading(): ?string
    {
        return 'View and manage all users in the system';
    }

    /**
     * Get the header actions for this page.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('New User')
                ->icon('heroicon-o-plus')
                ->modalHeading('Create New User')
                ->modalSubmitActionLabel('Create User')
                ->successNotificationTitle('User created successfully'),
        ];
    }
}
