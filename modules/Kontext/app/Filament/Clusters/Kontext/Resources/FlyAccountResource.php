<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources;

use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Filament\Clusters\Kontext;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages\CreateFlyAccount;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages\EditFlyAccount;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\FlyAccountResource\Pages\ListFlyAccounts;
use Modules\Kontext\Filament\Support\RuntimeHostActions;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Bring-your-own Fly.io account: a team connects its own Fly organisation,
 * and its container servers are deployed (and billed) there.
 *
 * Only the team owner manages accounts, since they hold an org API token.
 * Tenant filtering is explicit rather than Filament's tenancy global scope,
 * which would also hide platform hosts from deploy placement in this panel.
 */
class FlyAccountResource extends Resource
{
    protected static ?string $model = RuntimeHost::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cloud';

    protected static ?string $navigationLabel = 'Fly.io accounts';

    protected static ?string $modelLabel = 'Fly.io account';

    protected static ?string $slug = 'fly-accounts';

    protected static ?int $navigationSort = 3;

    protected static ?string $cluster = Kontext::class;

    protected static bool $isScopedToTenant = false;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('team_id', Filament::getTenant()?->getKey());
    }

    public static function isTeamOwner(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant !== null && $tenant->user_id === Auth::id();
    }

    public static function canViewAny(): bool
    {
        return static::isTeamOwner();
    }

    public static function canCreate(): bool
    {
        return static::isTeamOwner();
    }

    public static function canEdit($record): bool
    {
        return static::isTeamOwner() && $record->team_id === Filament::getTenant()?->getKey();
    }

    public static function canDelete($record): bool
    {
        return static::canEdit($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Fly.io organisation')
                ->description('Create an org-scoped token with `fly tokens create org <org>`. It is stored encrypted and never shown again.')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name')->required()->maxLength(120)->placeholder('e.g. Acme production'),
                    TextInput::make('credentials.org_slug')->label('Organisation slug')->required()->maxLength(120)->placeholder('personal'),
                    TextInput::make('credentials.api_token')
                        ->label('API token')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->placeholder(fn (string $operation) => $operation === 'edit' ? 'Unchanged' : 'FlyV1 fm2_…')
                        ->columnSpanFull(),
                    TextInput::make('region')->placeholder('cdg')->maxLength(8)->helperText('Default region for new machines.'),
                    Select::make('network')
                        ->options(['' => 'Public (https://kontext-{slug}.fly.dev)', 'flycast' => 'Private (Flycast)'])
                        ->default('')
                        ->helperText('Private requires Kontext to reach your Fly private network.'),
                    TextInput::make('max_containers')->label('Max machines')->numeric()->minValue(1)->default(20)->required(),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('region')->placeholder('—'),
                TextColumn::make('network')->formatStateUsing(fn (?string $state) => $state === 'flycast' ? 'Private' : 'Public')->placeholder('Public'),
                TextColumn::make('active_deployments_count')->label('Machines')
                    ->counts(['deployments as active_deployments_count' => fn ($query) => $query->whereIn('status', [
                        DeploymentStatus::Starting, DeploymentStatus::Healthy, DeploymentStatus::Unhealthy,
                    ])])
                    ->formatStateUsing(fn ($state, RuntimeHost $record) => "{$state} / {$record->max_containers}"),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_seen_at')->label('Last check')->since()->placeholder('Never')
                    ->description(fn (RuntimeHost $record) => $record->last_error),
            ])
            ->recordActions([
                RuntimeHostActions::testConnection(),
                EditAction::make(),
                RuntimeHostActions::remove(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlyAccounts::route('/'),
            'create' => CreateFlyAccount::route('/create'),
            'edit' => EditFlyAccount::route('/{record}/edit'),
        ];
    }
}
