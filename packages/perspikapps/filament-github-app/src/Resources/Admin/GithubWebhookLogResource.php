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
 * Provides read-only access with the ability to block or unblock event types per repository.
 */
class GithubWebhookLogResource extends CommonGithubWebhookLogResource
{
    public static function table(Table $table): Table
    {
        return parent::table($table)
            ->recordActions([
                Action::make('blockEventType')
                    ->label('Block event type for repo')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (GithubWebhookLog $record): bool => ! $record->is_blocked && $record->repository_id !== null)
                    ->action(function (GithubWebhookLog $record): void {
                        $repository = $record->repository;
                        $repository->blocked_event_types = array_unique(
                            array_merge($repository->blocked_event_types ?? [], [$record->event_type])
                        );
                        $repository->save();
                    }),
                Action::make('unblockEventType')
                    ->label('Unblock event type for repo')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (GithubWebhookLog $record): bool => $record->is_blocked && $record->repository_id !== null)
                    ->action(function (GithubWebhookLog $record): void {
                        $repository = $record->repository;
                        $repository->blocked_event_types = array_values(
                            array_filter(
                                $repository->blocked_event_types ?? [],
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
