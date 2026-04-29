<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\TeamResource\Pages;

use App\Filament\Admin\Resources\TeamResource;
use Filament\Actions;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * List Teams Page for Team Resource
 *
 * This page handles the listing and management of teams in the admin panel.
 * It follows Filament's conventions for resource list pages and provides
 * additional actions for team management.
 *
 * @description List page for managing teams in the admin panel
 */
class ListTeams extends ListRecords
{
    /**
     * The resource this page belongs to.
     */
    protected static string $resource = TeamResource::class;

    /**
     * Get the page title.
     */
    public function getTitle(): string
    {
        return 'Teams';
    }

    /**
     * Get the breadcrumb for this page.
     */
    public function getBreadcrumb(): string
    {
        return 'All Teams';
    }

    /**
     * Get the header actions for this page.
     *
     * @return array<Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Create Team')
                ->icon('heroicon-o-plus')
                ->modalHeading('Create New Team')
                ->modalSubmitActionLabel('Create Team')
                ->successNotificationTitle('Team created successfully'),
        ];
    }
}
