<?php

declare(strict_types=1);

namespace App\Filament\Admin\Resources\TeamResource\Pages;

use App\Filament\Admin\Resources\TeamResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Create Team Page for Team Resource
 *
 * This page handles the creation of new teams in the admin panel.
 * It follows Filament's conventions for resource create pages and provides
 * custom handling for team creation logic.
 *
 * @description Create page for adding new teams in the admin panel
 */
class CreateTeam extends CreateRecord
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
        return 'Create Team';
    }

    /**
     * Get the breadcrumb for this page.
     */
    public function getBreadcrumb(): string
    {
        return 'Create';
    }

    /**
     * Handle the record creation.
     */
    protected function handleRecordCreation(array $data): Model
    {
        // Ensure personal teams only have the owner as a member
        if ($data['personal_team'] ?? false) {
            $data['users'] = [$data['user_id']];
        }

        $record = static::getModel()::create(
            [
                'name' => $data['name'],
                'user_id' => $data['user_id'],
                'personal_team' => $data['personal_team'] ?? false,
            ]
        );

        // Attach users to the team if specified
        if (! empty($data['users'])) {
            $record->users()->attach($data['users']);
        }

        return $record;
    }

    /**
     * Get the redirect URL after creation.
     */
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * Get the creation notification title.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Team created successfully';
    }
}
