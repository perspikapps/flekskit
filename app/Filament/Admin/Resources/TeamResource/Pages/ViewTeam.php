<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\TeamResource\Pages;

use App\Filament\Admin\Resources\TeamResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * View Team Page for Team Resource
 *
 * This page displays detailed information about a specific team in the admin panel.
 * It follows Filament's conventions for resource view pages and provides
 * additional actions for team management.
 *
 * @description View page for displaying team details in the admin panel
 */
class ViewTeam extends ViewRecord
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
        return "Team: {$this->getRecord()->name}";
    }

    /**
     * Get the breadcrumb for this page.
     */
    public function getBreadcrumb(): string
    {
        return $this->getRecord()->name;
    }

    /**
     * Get the header actions for this page.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Team')
                ->icon('heroicon-o-pencil'),

            Action::make('view_members')
                ->label('View Members')
                ->icon('heroicon-o-users')
                ->color('info')
                ->modalHeading(fn () => "Members of {$this->getRecord()->name}")
                ->modalDescription('Team members and their roles')
                ->modalContent(fn () => view('filament.admin.teams.members-modal', ['team' => $this->getRecord()]))
                ->modalFooterActions(
                    [
                        Action::make('close')
                            ->label('Close')
                            ->color('gray')
                            ->close(),
                    ]
                ),

            DeleteAction::make()
                ->label('Delete Team')
                ->icon('heroicon-o-trash')
                ->requiresConfirmation()
                ->modalHeading('Delete Team')
                ->modalDescription(
                    fn () => $this->getRecord()->personal_team
                        ? 'Are you sure you want to delete this personal team? This will affect the owner\'s account settings.'
                        : 'Are you sure you want to delete this team? All team members will lose access to team resources.'
                )
                ->modalSubmitActionLabel('Yes, delete')
                ->successRedirectUrl(static fn () => TeamResource::getUrl('index'))
                ->successNotificationTitle('Team deleted successfully'),
        ];
    }
}
