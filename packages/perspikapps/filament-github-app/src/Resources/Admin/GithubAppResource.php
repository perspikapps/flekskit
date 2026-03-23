<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\CreateGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\EditGithubApp;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource\Pages\ListGithubApps;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubAppResource as CommonGithubAppResource;

/**
 * GitHub App Resource for Admin Panel
 *
 * This resource is tenant-agnostic and only accessible by global administrators.
 * It provides full CRUD operations for managing GitHub Apps across all tenants.
 */
class GithubAppResource extends CommonGithubAppResource
{
    /**
     * Admin panel does not expose the authorize action because tenant context is unknown.
     */
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                EditAction::make(),
            ]);
    }

    /**
     * Admin panel must always list all apps, regardless of domain visibility.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('installs');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubApps::route('/'),
            'create' => CreateGithubApp::route('/create'),
            'edit' => EditGithubApp::route('/{record}/edit'),
        ];
    }

    /**
     * Only global admin can access this resource
     */
    public static function canAccess(): bool
    {
        return true;
    }
}
