<?php

namespace Perspikapps\FilamentFlyio\Resources\Common;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Perspikapps\LaravelFlyio\Models\FlyAccount;

/**
 * Shared definition of Fly.io account screens (mirrors filament-github-app's
 * Common resources). The API token is write-only: never filled back into
 * forms, and a blank value on update keeps the stored token.
 */
abstract class FlyAccountResource extends Resource
{
    protected static ?string $model = FlyAccount::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cloud';

    protected static ?string $navigationLabel = 'Accounts';

    protected static ?string $modelLabel = 'Fly.io account';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug = 'flyio-accounts';

    protected static bool $isScopedToTenant = false;

    public static function getNavigationGroup(): ?string
    {
        return config('filament-flyio.navigation_group', 'Fly.io');
    }

    /**
     * @return array<int, Component|Field>
     */
    public static function accountFields(bool $creating = true): array
    {
        return [
            TextInput::make('name')->required()->maxLength(120)->placeholder('e.g. Acme production'),
            TextInput::make('org_slug')->label('Organisation slug')->required()->maxLength(120)->placeholder('personal'),
            TextInput::make('api_token')
                ->label('API token')
                ->password()
                ->revealable()
                ->required($creating)
                ->placeholder($creating ? 'FlyV1 fm2_…' : 'Unchanged')
                ->helperText('Create an org-scoped token with `fly tokens create org <org>`. Stored encrypted, never shown again.')
                ->columnSpanFull(),
            TextInput::make('region')->placeholder('cdg')->maxLength(8)->helperText('Default region for new machines.'),
            Select::make('network')
                ->options(['' => 'Public', 'flycast' => 'Private (Flycast)'])
                ->default('')
                ->selectablePlaceholder(false),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Fly.io organisation')
                ->columns(['default' => 1, 'md' => 2])
                ->schema(static::accountFields(creating: $schema->getOperation() === 'create')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(static::tableColumns())
            ->defaultSort('name');
    }

    /**
     * @return array<int, Column>
     */
    public static function tableColumns(): array
    {
        return [
            TextColumn::make('name')->searchable()->sortable(),
            TextColumn::make('org_slug')->label('Organisation')->searchable(),
            TextColumn::make('region')->placeholder('—'),
            TextColumn::make('network')->formatStateUsing(fn (?string $state) => $state === 'flycast' ? 'Private' : 'Public')->placeholder('Public'),
            IconColumn::make('is_active')->label('Active')->boolean(),
            TextColumn::make('last_checked_at')->label('Last check')->since()->placeholder('Never')
                ->description(fn (FlyAccount $record) => $record->last_error),
        ];
    }
}
