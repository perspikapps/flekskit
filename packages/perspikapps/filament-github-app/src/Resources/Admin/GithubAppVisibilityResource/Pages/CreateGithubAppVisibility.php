<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * Create page for GitHub App Visibility records.
 *
 * Overrides the common form to replace the single-tenant Select with a
 * CheckboxList that supports text filtering and multi-team selection — one
 * visibility record is created per selected team.
 */
class CreateGithubAppVisibility extends CreateRecord
{
    protected static string $resource = GithubAppVisibilityResource::class;

    /**
     * Pre-fill the github_app_id from the `?github_app_id=` query param
     * (set when navigating here from the "Save & Create Visibility" button
     * on the app edit page).
     */
    public function mount(): void
    {
        parent::mount();

        if ($githubAppId = request()->query('github_app_id')) {
            $this->form->fill(['github_app_id' => (int) $githubAppId]);
        }
    }

    /**
     * Override the form to use a searchable CheckboxList for tenant selection.
     */
    public function form(Schema $schema): Schema
    {
        $tenantModel = config('github-app.tenant_model');

        return $schema->components([
            Select::make('github_app_id')
                ->label('GitHub App')
                ->helperText('The GitHub App to control visibility for.')
                ->options(fn () => GithubApp::query()->pluck('name', 'id')->all())
                ->required()
                ->searchable()
                ->preload(),

            CheckboxList::make('tenant_ids')
                ->label('Teams')
                ->helperText('Select one or more teams. One visibility record will be created per selection.')
                ->options(fn () => $tenantModel ? $tenantModel::query()->pluck('name', 'id')->all() : [])
                ->searchable()
                ->bulkToggleable()
                ->required(),

            Hidden::make('tenant_type')
                ->default(fn () => $tenantModel ? (new $tenantModel)->getMorphClass() : null),

            Toggle::make('enabled')
                ->label('Enabled')
                ->helperText('When enabled, the app is visible to users in these teams.')
                ->default(true),
        ]);
    }

    /**
     * Create one visibility record per selected team (upsert to avoid duplicates).
     */
    protected function handleRecordCreation(array $data): Model
    {
        $tenantIds = $data['tenant_ids'] ?? [];
        $tenantType = $data['tenant_type'];
        $githubAppId = $data['github_app_id'];
        $enabled = $data['enabled'] ?? true;

        $first = null;

        foreach ($tenantIds as $tenantId) {
            $record = GithubAppVisibility::updateOrCreate(
                [
                    'github_app_id' => $githubAppId,
                    'tenant_type' => $tenantType,
                    'tenant_id' => $tenantId,
                ],
                ['enabled' => $enabled]
            );

            $first ??= $record;
        }

        // Return at least an empty model so Filament's post-create redirect works
        return $first ?? new GithubAppVisibility;
    }
}
