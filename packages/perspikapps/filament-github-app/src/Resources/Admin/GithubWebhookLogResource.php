<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Filament\Actions\Action;
use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubWebhookLogResource\Pages\ListGithubWebhookLogs;
use Perspikapps\FilamentGithubApp\Resources\Common\GithubWebhookLogResource as CommonGithubWebhookLogResource;
use Perspikapps\LaravelGithubApp\Models\GithubWebhookLog;

/**
 * GitHub Webhook Log Resource for Admin Panel.
 *
 * Provides read-only access with the ability to allow or disallow event types per repository.
 */
class GithubWebhookLogResource extends CommonGithubWebhookLogResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                Action::make('allowEventType')
                    ->label('Allow event type for repo')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (GithubWebhookLog $record): bool => $record->is_blocked && $record->repository_id !== null)
                    ->action(function (GithubWebhookLog $record): void {
                        $repository = $record->repository;
                        $repository->allowed_event_types = array_unique(
                            array_merge($repository->allowed_event_types ?? [], [$record->event_type])
                        );
                        $repository->save();
                    }),
                Action::make('disallowEventType')
                    ->label('Disallow event type for repo')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (GithubWebhookLog $record): bool => ! $record->is_blocked && $record->repository_id !== null)
                    ->action(function (GithubWebhookLog $record): void {
                        $repository = $record->repository;
                        $existing = $repository->allowed_event_types ?? null;

                        // If allowed_event_types is null/empty it means "all allowed".
                        // To disallow a specific type we need to build an explicit allowlist
                        // containing every known type EXCEPT this one.
                        $allTypes = ['push', 'pull_request', 'issues', 'installation', 'release'];
                        $allowed = $existing !== null && count($existing) > 0
                            ? $existing
                            : $allTypes;

                        $repository->allowed_event_types = array_values(
                            array_filter(
                                $allowed,
                                fn (string $type): bool => $type !== $record->event_type
                            )
                        );
                        $repository->save();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubWebhookLogs::route('/'),
        ];
    }
}
