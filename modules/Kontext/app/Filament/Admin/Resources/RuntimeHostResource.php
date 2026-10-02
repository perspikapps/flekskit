<?php

namespace Modules\Kontext\Filament\Admin\Resources;

use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\CreateRuntimeHost;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\EditRuntimeHost;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\ListRuntimeHosts;
use Modules\Kontext\Filament\Support\RuntimeHostActions;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Platform-operator management of container runtime hosts: platform hosts
 * (created here) and, read-mostly, the Fly.io accounts teams connected.
 */
class RuntimeHostResource extends Resource
{
    protected static ?string $model = RuntimeHost::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|\UnitEnum|null $navigationGroup = 'Kontext';

    protected static ?string $navigationLabel = 'Runtime hosts';

    protected static bool $isScopedToTenant = false;

    public static function form(Schema $schema): Schema
    {
        $driver = fn (Get $get) => $get('driver');

        return $schema->components([
            Section::make('Host')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    Select::make('driver')->options(DriverType::options())->required()->live(),
                    TextInput::make('endpoint')
                        ->placeholder(fn (Get $get) => $get('driver') === DriverType::Fly->value ? 'https://api.machines.dev/v1' : 'unix:///var/run/docker.sock or https://docker-1:2376')
                        ->helperText('Docker: unix socket path or TCP+TLS URL. Fly: Machines API URL.'),
                    TextInput::make('network')
                        ->placeholder(fn (Get $get) => $get('driver') === DriverType::Fly->value ? 'flycast (private) or empty (public)' : 'kontext')
                        ->helperText('Docker: bridge network. Fly: "flycast" keeps apps private.'),
                    TextInput::make('public_host')
                        ->helperText('Remote Docker only: address Kontext reaches published ports on. Leave empty for a local daemon.')
                        ->visible(fn (Get $get) => $driver($get) === DriverType::Docker->value),
                    Select::make('fly_account_id')
                        ->label('Fly.io account')
                        ->relationship('flyAccount', 'name', fn ($query) => $query->whereNull('owner_type'))
                        ->helperText('Platform accounts are managed under Fly.io → Accounts. Tenant accounts get their host automatically.')
                        ->required(fn (Get $get) => $driver($get) === DriverType::Fly->value)
                        ->visible(fn (Get $get) => $driver($get) === DriverType::Fly->value),
                    TextInput::make('region')->visible(fn (Get $get) => $driver($get) === DriverType::Fly->value),
                    TextInput::make('max_containers')->numeric()->minValue(1)->default(50)->required(),
                    Toggle::make('is_builder')->label('Can build images')->inline(false),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                ]),
            Section::make('Credentials')
                ->description('Stored encrypted. Leave secret fields empty to keep the current value.')
                ->visible(fn (Get $get) => $get('driver') === DriverType::Docker->value)
                ->statePath('credentials')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Textarea::make('ca_cert')->label('CA certificate (PEM)')->rows(3)
                        ->visible(fn (Get $get) => $get('../driver') === DriverType::Docker->value),
                    Textarea::make('client_cert')->label('Client certificate (PEM)')->rows(3)
                        ->visible(fn (Get $get) => $get('../driver') === DriverType::Docker->value),
                    Textarea::make('client_key')->label('Client key (PEM)')->rows(3)
                        ->visible(fn (Get $get) => $get('../driver') === DriverType::Docker->value),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('team.name')->label('Owner')->placeholder('Platform')->searchable(),
                TextColumn::make('driver')->badge()
                    ->description(fn (RuntimeHost $record) => $record->flyAccount?->org_slug),
                TextColumn::make('endpoint')->limit(40)->toggleable(),
                TextColumn::make('active_deployments_count')->label('Containers')
                    ->counts(['deployments as active_deployments_count' => fn ($query) => $query->whereIn('status', [
                        DeploymentStatus::Starting, DeploymentStatus::Healthy, DeploymentStatus::Unhealthy,
                    ])])
                    ->formatStateUsing(fn ($state, RuntimeHost $record) => "{$state} / {$record->max_containers}"),
                IconColumn::make('is_builder')->label('Builder')->boolean(),
                IconColumn::make('is_active')->label('Active')->boolean(),
                TextColumn::make('last_seen_at')->since()->placeholder('Never')
                    ->description(fn (RuntimeHost $record) => $record->last_error),
            ])
            ->filters([
                TernaryFilter::make('team_id')
                    ->label('Owner')
                    ->nullable()
                    ->trueLabel('Team accounts')
                    ->falseLabel('Platform hosts'),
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
            'index' => ListRuntimeHosts::route('/'),
            'create' => CreateRuntimeHost::route('/create'),
            'edit' => EditRuntimeHost::route('/{record}/edit'),
        ];
    }
}
