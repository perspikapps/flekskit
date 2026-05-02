<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubWebhookLogResource as CommonGithubWebhookLogResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource\Pages\ListGithubWebhookLogs;

/**
 * GitHub Webhook Log resource for the user panel.
 */
class GithubWebhookLogResource extends CommonGithubWebhookLogResource
{
    public static function getEloquentQuery(): Builder
    {
        $tenantAppIds = \Perspikapps\LaravelGithubApp\Models\GithubApp::query()
            ->where('tenant_id', filament()->getTenant()?->id)
            ->pluck('id');

        return parent::getEloquentQuery()->whereIn('app_id', $tenantAppIds);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubWebhookLogs::route('/'),
        ];
    }
}
