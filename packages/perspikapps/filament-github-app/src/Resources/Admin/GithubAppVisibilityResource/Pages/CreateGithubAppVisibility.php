<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * Create page for GitHub App Visibility records.
 *
 * Overrides the common form to:
 *  - pre-fill the app selector from the ?github_app_id= query param
 *  - filter the tenant dropdown to only show tenants not yet associated with the selected app
 */
class CreateGithubAppVisibility extends CreateRecord
{
    protected static string $resource = GithubAppVisibilityResource::class;

    /**
     * After saving, return to the list page rather than the edit page.
     */
    protected function getRedirectUrl(): string
    {
        return GithubAppVisibilityResource::getUrl('index');
    }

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
     * Override the form with a reactive app selector and a filtered tenant autocomplete.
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
                ->preload()
                ->live(),

            Select::make('tenant_id')
                ->label('Team')
                ->helperText(fn (Get $get) => blank($get('github_app_id'))
                    ? 'Select a GitHub App first.'
                    : 'Only teams without an existing association for this app are listed.')
                ->options(function (Get $get) use ($tenantModel) {
                    if (! $tenantModel) {
                        return [];
                    }

                    $query = $tenantModel::query();
                    $appId = $get('github_app_id');

                    if ($appId) {
                        $existing = GithubAppVisibility::where('github_app_id', $appId)
                            ->pluck('tenant_id')
                            ->all();

                        if ($existing) {
                            $query->whereNotIn('id', $existing);
                        }
                    }

                    return $query->pluck('name', 'id')->all();
                })
                ->required()
                ->searchable()
                ->preload()
                ->disabled(fn (Get $get) => blank($get('github_app_id'))),

            Hidden::make('tenant_type')
                ->default(fn () => $tenantModel ? (new $tenantModel)->getMorphClass() : null),

            Toggle::make('enabled')
                ->label('Enabled')
                ->helperText('When enabled, the app is visible to users in this team.')
                ->default(true),
        ]);
    }
}
