<?php

namespace Perspikapps\FilamentGithubApp\Resources\User;

use Illuminate\Database\Eloquent\Builder;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubWebhookLogResource as CommonGithubWebhookLogResource;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource\Pages\ListGithubWebhookLogs;
use Perspikapps\FilamentGithubApp\Resources\User\GithubWebhookLogResource\Pages\ViewGithubWebhookLog;
use Perspikapps\LaravelGithubApp\Models\GithubInstallation;

/**
 * GitHub Webhook Log resource for the user panel.
 *
 * Scopes events to installations belonging to the current tenant.
 */
class GithubWebhookLogResource extends CommonGithubWebhookLogResource
{
    public static function getEloquentQuery(): Builder
    {
        $tenantInstallationIds = GithubInstallation::query()
            ->where('tenant_id', filament()->getTenant()?->id)
            ->pluck('id');

        return parent::getEloquentQuery()
            ->whereIn('installation_id', $tenantInstallationIds);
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
            'view' => ViewGithubWebhookLog::route('/{record}'),
        ];
    }
}
