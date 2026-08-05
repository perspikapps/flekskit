<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppInstallationResource;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubTarget;

class ListGithubAppInstallations extends ListRecords
{
    protected static string $resource = GithubAppInstallationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            static::triggerInstallAction(),
        ];
    }

    /**
     * Header action that opens the GitHub App installation flow for a chosen
     * app and scope (an existing target, site-wide, or a specific team/org).
     */
    protected static function triggerInstallAction(): Action
    {
        return Action::make('trigger_install')
            ->label('Trigger Install')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('primary')
            ->form([
                Select::make('app_id')
                    ->label('GitHub App')
                    ->helperText('The GitHub App to install.')
                    ->options(fn () => GithubAppModel::query()->where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->live(),
                Select::make('scope')
                    ->label('Install Scope')
                    ->helperText('Selected: reinstall on a target that already has an installation of this app. Site Wide: open GitHub\'s install page and pick any account. Team: install on a specific organisation.')
                    ->options([
                        'selected' => 'Selected',
                        'site_wide' => 'Site Wide',
                        'team' => 'Team',
                    ])
                    ->default('site_wide')
                    ->required()
                    ->live(),
                Select::make('target_id')
                    ->label('Target')
                    ->helperText('The GitHub account to install the app on.')
                    ->options(function (Get $get) {
                        $query = GithubTarget::query()->where('app_id', $get('app_id'));

                        if ($get('scope') === 'selected') {
                            $query->whereHas('installations');
                        } elseif ($get('scope') === 'team') {
                            $query->where('github_target_type', 'organization');
                        }

                        return $query->pluck('github_target_login', 'id');
                    })
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get): bool => in_array($get('scope'), ['selected', 'team'], true)),
            ])
            ->action(function (array $data): void {
                $app = GithubAppModel::find($data['app_id']);

                if (! $app?->slug) {
                    Notification::make()
                        ->title('Cannot trigger install')
                        ->body('The selected GitHub App has no slug configured.')
                        ->danger()
                        ->send();

                    return;
                }

                $url = 'https://github.com/apps/'.rawurlencode($app->slug).'/installations/new';

                if ($data['scope'] !== 'site_wide') {
                    $target = GithubTarget::find($data['target_id']);

                    if (! $target) {
                        Notification::make()
                            ->title('Cannot trigger install')
                            ->body('The selected target was not found.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $url .= '/permissions?target_id='.$target->id;
                }

                $this->redirect($url);
            });
    }
}
