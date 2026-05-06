<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Perspikapps\LaravelGithubApp\Models\GithubRepository;

/**
 * Shared GitHub Repository resource definition.
 */
abstract class GithubRepositoryResource extends Resource
{
    protected static ?string $model = GithubRepository::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-code-bracket';

    protected static ?string $navigationLabel = 'Repositories';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 40;

    protected static ?string $slug = 'github-repositories';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total GitHub Repositories count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->sortable(),
                TextColumn::make('full_name')
                    ->label('Repository')
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => static::getRepositoryUrl($record))
                    ->openUrlInNewTab(),
                TextColumn::make('installation.target_login')
                    ->label('Target')
                    ->placeholder('N/A')
                    ->sortable()
                    ->url(fn ($record): ?string => static::getTargetUrl($record)),
                TextColumn::make('app.name')
                    ->label('App')
                    ->sortable()
                    ->url(fn ($record): ?string => static::getAppUrl($record)),
                TextColumn::make('description')
                    ->limit(50)
                    ->placeholder('N/A'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    /**
     * Maximum total length of a GitHub username (GitHub enforces 39 characters).
     *
     * @see https://docs.github.com/en/get-started/using-github/github-glossary#username
     */
    protected const GITHUB_USERNAME_MAX_LENGTH = 39;

    /**
     * Build a safe, clickable GitHub URL for a repository.
     *
     * Encodes each path segment individually so that special characters are safe,
     * while preserving the slash separator (as required by the issue).
     */
    protected static function getRepositoryUrl($record): ?string
    {
        if ($record->url) {
            return $record->url;
        }

        $fullName = $record->full_name;

        if (! $fullName || ! str_contains($fullName, '/')) {
            return null;
        }

        [$owner, $repo] = explode('/', $fullName, 2);

        return 'https://github.com/'.rawurlencode($owner).'/'.rawurlencode($repo);
    }

    /**
     * Resolve the URL to the GithubTargetResource for the given repository
     * (via the installation's target_login).
     */
    protected static function getTargetUrl($record): ?string
    {
        $login = $record->installation?->target_login;

        if (! $login) {
            return null;
        }

        // GitHub usernames: 1 required char + 0 to (MAX-1) additional chars = 1..MAX total
        if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9-]{0,'.(self::GITHUB_USERNAME_MAX_LENGTH - 1).'}$/', $login)) {
            return 'https://github.com/'.rawurlencode($login);
        }

        return null;
    }

    /**
     * Resolve the URL to the GithubAppResource edit page.
     */
    protected static function getAppUrl($record): ?string
    {
        if (! $record->app_id) {
            return null;
        }

        try {
            return GithubAppResource::getUrl('edit', ['record' => $record->app_id]);
        } catch (\Throwable) {
            return null;
        }
    }
}
