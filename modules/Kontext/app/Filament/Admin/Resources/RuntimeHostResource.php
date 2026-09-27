<?php

namespace Modules\Kontext\Filament\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Kontext\Actions\Runtime\CheckRuntimeHost;
use Modules\Kontext\Enums\DeploymentStatus;
use Modules\Kontext\Enums\DriverType;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\CreateRuntimeHost;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\EditRuntimeHost;
use Modules\Kontext\Filament\Admin\Resources\RuntimeHostResource\Pages\ListRuntimeHosts;
use Modules\Kontext\Models\RuntimeHost;

/**
 * Platform-operator management of container runtime hosts.
 */
class RuntimeHostResource extends Resource
{
    protected static ?string $model = RuntimeHost::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|\UnitEnum|null $navigationGroup = 'Kontext';

    protected static ?string $navigationLabel = 'Runtime hosts';

    protected static bool $isScopedToTenant = false;

    /**
     * Secret credential fields: left blank on edit keeps the stored value.
     *
     * @var array<int, string>
     */
    public const SECRET_FIELDS = ['api_token', 'client_key'];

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
                    TextInput::make('region')->visible(fn (Get $get) => $driver($get) === DriverType::Fly->value),
                    TextInput::make('max_containers')->numeric()->minValue(1)->default(50)->required(),
                    Toggle::make('is_builder')->label('Can build images')->inline(false),
                    Toggle::make('is_active')->label('Active')->default(true)->inline(false),
                ]),
            Section::make('Credentials')
                ->description('Stored encrypted. Leave secret fields empty to keep the current value.')
                ->statePath('credentials')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('api_token')->label('Fly API token')->password()->revealable()
                        ->visible(fn (Get $get) => $get('../driver') === DriverType::Fly->value),
                    TextInput::make('org_slug')->label('Fly organisation')->placeholder('personal')
                        ->visible(fn (Get $get) => $get('../driver') === DriverType::Fly->value),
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
                TextColumn::make('driver')->badge(),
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
            ->recordActions([
                Action::make('check')
                    ->label('Test connection')
                    ->icon('heroicon-o-signal')
                    ->action(function (RuntimeHost $record) {
                        $ok = (new CheckRuntimeHost)->handle($record);
                        $notification = Notification::make()->title($ok ? 'Host reachable' : 'Host unreachable')->body($record->last_error);
                        $ok ? $notification->success()->send() : $notification->danger()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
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
