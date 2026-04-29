<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\TeamResource\Pages;

use App\Filament\Admin\Resources\TeamResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit Team Page for Team Resource
 *
 * This page handles the editing of existing teams in the admin panel.
 * It follows Filament's conventions for resource edit pages and provides
 * custom handling for team update logic.
 *
 * @description Edit page for modifying team details in the admin panel
 */
class EditTeam extends EditRecord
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
        return "Edit Team: {$this->getRecord()->name}";
    }

    /**
     * Get the breadcrumb for this page.
     */
    public function getBreadcrumb(): string
    {
        return 'Edit';
    }

    /**
     * Get the header actions for this page.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->label('View Team')
                ->icon('heroicon-o-eye'),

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

    /**
     * Handle the record update.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Update basic team information
        $record->update(
            [
                'name' => $data['name'],
                'user_id' => $data['user_id'],
                'personal_team' => $data['personal_team'] ?? false,
            ]
        );

        // Handle team members
        if ($data['personal_team'] ?? false) {
            // For personal teams, only the owner should be a member
            $record->users()->sync([$data['user_id']]);
        } else {
            // For collaborative teams, sync the selected users
            $users = $data['users'] ?? [];
            // Always include the owner in the team
            if (! in_array($data['user_id'], $users)) {
                $users[] = $data['user_id'];
            }
            $record->users()->sync($users);
        }

        return $record;
    }

    /**
     * Get the redirect URL after saving.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * Get the saved notification title.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Team updated successfully';
    }
}
