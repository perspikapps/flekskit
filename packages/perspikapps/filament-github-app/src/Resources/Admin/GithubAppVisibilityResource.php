<?php

namespace Perspikapps\FilamentGithubApp\Resources\Admin;

use Exception;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\CreateGithubAppVisibility;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\EditGithubAppVisibility;
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppVisibilityResource\Pages\ListGithubAppVisibilities;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * GitHub App Visibility Resource for Admin Panel
 *
 * This resource allows global administrators to manage which GitHub Apps
 * are visible to which tenants for specific modules. The resource is global
 * (not tenant-scoped) but manages per-tenant visibility rules.
 */
class GithubAppVisibilityResource extends Resource
{
    protected static ?string $model = GithubAppVisibility::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-eye';

    protected static ?string $navigationLabel = 'App Visibility';

    protected static string|\UnitEnum|null $navigationGroup = 'GitHub Integration';

    protected static ?string $slug = 'github-app-visibility';

    protected static bool $isScopedToTenant = false;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('github_app_id')
                    ->label('GitHub App')
                    ->relationship('githubApp', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('module_name')
                    ->label('Module Name')
                    ->required()
                    ->placeholder('e.g., SynoPkgHub, Taskadabra')
                    ->helperText('The module name this visibility rule applies to'),

                TextInput::make('related_key')
                    ->label('Related Key')
                    ->required()
                    ->placeholder(function () {
                        $keyField = config('github-app.visibility.related_key_field', 'slug');
                        $relatedType = config('github-app.visibility.related_type', 'team');

                        return "e.g., team-slug (key field: {$keyField} for {$relatedType})";
                    })
                    ->helperText(function () {
                        $relatedType = config('github-app.visibility.related_type', 'team');
                        $keyField = config('github-app.visibility.related_key_field', 'slug');

                        return "The {$keyField} of the {$relatedType} this visibility rule applies to";
                    }),

                Toggle::make('is_enabled')
                    ->label('Enabled')
                    ->default(false)
                    ->helperText('Whether this app is visible to the related entity for this module'),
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

                TextColumn::make('module_name')
                    ->label('Module')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('info'),

                TextColumn::make('related_type_display')
                    ->label('Related Type')
                    ->getStateUsing(function () {
                        return config('github-app.visibility.related_type', 'team');
                    })
                    ->badge()
                    ->color('warning'),

                TextColumn::make('related_key')
                    ->label('Related Key')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('related_entity_name')
                    ->label('Entity Name')
                    ->getStateUsing(function ($record) {
                        $relatedModel = config('github-app.visibility.related_model');
                        $keyField = config('github-app.visibility.related_key_field', 'slug');

                        if (! $relatedModel || ! $record->related_key) {
                            return 'N/A';
                        }

                        try {
                            $entity = $relatedModel::where($keyField, $record->related_key)->first();

                            return $entity?->name ?? $record->related_key;
                        } catch (Exception $e) {
                            return $record->related_key;
                        }
                    })
                    ->searchable(),

                IconColumn::make('is_enabled')
                    ->label('Enabled')
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('github_app_id')
                    ->label('GitHub App')
                    ->relationship('githubApp', 'name')
                    ->searchable()
                    ->preload(),

                Filter::make('module_name')
                    ->schema([
                        TextInput::make('module_name')->label('Module Name'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when(
                            $data['module_name'],
                            fn ($query, $value) => $query->where('module_name', 'like', "%{$value}%")
                        );
                    }),

                Filter::make('related_key')
                    ->schema([
                        TextInput::make('related_key')->label('Related Key'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when(
                            $data['related_key'],
                            fn ($query, $value) => $query->where('related_key', 'like', "%{$value}%")
                        );
                    }),

                TernaryFilter::make('is_enabled')
                    ->label('Status')
                    ->placeholder('All')
                    ->trueLabel('Enabled')
                    ->falseLabel('Disabled'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGithubAppVisibilities::route('/'),
            'create' => CreateGithubAppVisibility::route('/create'),
            'edit' => EditGithubAppVisibility::route('/{record}/edit'),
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
