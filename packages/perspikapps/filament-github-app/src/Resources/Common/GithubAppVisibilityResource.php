<?php

namespace Perspikapps\FilamentGithubApp\Resources\Common;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use Perspikapps\LaravelGithubApp\GithubApp as GithubAppPackage;
use Perspikapps\LaravelGithubApp\Models\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * Shared GitHub App Visibility resource definition.
 *
 * @description Allows admins to control which GitHub Apps are visible per tenant.
 *              No record = hidden (opt-in default). A disabled record keeps an audit trail.
 */
abstract class GithubAppVisibilityResource extends Resource
{
    protected static ?string $model = GithubAppVisibility::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-eye';

    protected static ?string $navigationLabel = 'Tenant Visibility';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?int $navigationSort = 60;

    protected static ?string $slug = 'github-app-visibility';

    protected static bool $isScopedToTenant = false;

    /**
     * Get the navigation badge showing total visibility record count.
     */
    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Schema $schema): Schema
    {
        $tenantModel = GithubAppPackage::tenantModel();

        return $schema
            ->components([
                Select::make('github_app_id')
                    ->label('GitHub App')
                    ->helperText('The GitHub App to control visibility for.')
                    ->options(fn () => GithubApp::query()->pluck('name', 'id')->all())
                    ->required()
                    ->searchable()
                    ->preload()
                    ->reactive(),

                Select::make('tenant_id')
                    ->label('Tenant')
                    ->helperText('The tenant (e.g. team or organisation) that should see this app.')
                    ->options(fn () => $tenantModel ? $tenantModel::query()->pluck('name', 'id')->all() : [])
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule
                            ->where('github_app_id', $get('github_app_id'))
                            ->where('tenant_type', $get('tenant_type')),
                    )
                    ->validationMessages(['unique' => 'This team already has a visibility record for this app.'])
                    ->searchable()
                    ->preload()
                    ->afterStateUpdated(function ($set) use ($tenantModel) {
                        if ($tenantModel) {
                            $set('tenant_type', (new $tenantModel)->getMorphClass());
                        }
                    })
                    ->reactive(),

                Hidden::make('tenant_type')
                    ->default(fn () => $tenantModel ? (new $tenantModel)->getMorphClass() : null),

                Toggle::make('enabled')
                    ->label('Enabled')
                    ->helperText('When enabled, the app is visible to users in this tenant. When disabled, the record is kept for auditing but the app remains hidden.')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('githubApp.name')
                    ->label('GitHub App')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tenant_name')
                    ->label('Tenant')
                    ->state(fn (GithubAppVisibility $record): string => $record->tenant?->name ?? "{$record->tenant_type} #{$record->tenant_id}")
                    ->placeholder('N/A'),

                TextColumn::make('tenant_type')
                    ->label('Tenant Type')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                IconColumn::make('enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('enabled')
                    ->label('Status')
                    ->options([
                        '1' => 'Enabled',
                        '0' => 'Disabled',
                    ]),
                SelectFilter::make('github_app_id')
                    ->label('GitHub App')
                    ->options(fn () => GithubApp::query()->pluck('name', 'id')->all())
                    ->searchable(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }
}
