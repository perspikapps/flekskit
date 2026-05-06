<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource\Pages\ListGithubWebhookLogs;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource\Pages\ViewGithubWebhookLog;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubWebhookLogResource as CommonGithubWebhookLogResource;

/**
 * GitHub Webhook Log Resource for Admin Panel.
 *
 * Read-only access to all webhook events across all apps and installations.
 * The event-blocking feature has been removed; all webhooks are dispatched.
 */
class GithubWebhookLogResource extends CommonGithubWebhookLogResource
{
    public static function canAccess(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubWebhookLogs::route('/'),
            'view' => ViewGithubWebhookLog::route('/{record}'),
        ];
    }
}
