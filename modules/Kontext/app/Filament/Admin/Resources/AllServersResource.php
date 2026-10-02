<?php

namespace Modules\Kontext\Filament\Admin\Resources;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Kontext\Enums\Runtime;
use Modules\Kontext\Enums\Visibility;
use Modules\Kontext\Filament\Admin\Resources\AllServersResource\Pages\ListAllServers;
use Modules\Kontext\Models\McpServer;

/**
 * Cross-tenant moderation of hosted servers: operators can suspend any server.
 */
class AllServersResource extends Resource
{
    protected static ?string $model = McpServer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Kontext';

    protected static ?string $navigationLabel = 'All servers';

    protected static ?string $slug = 'kontext-servers';

    protected static bool $isScopedToTenant = false;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('team')->withCount('requestLogs'))
            ->columns([
                TextColumn::make('name')->searchable()->description(fn (McpServer $record) => $record->slug),
                TextColumn::make('team.name')->label('Team')->searchable(),
                TextColumn::make('runtime')->badge(),
                TextColumn::make('visibility')->badge(),
                TextColumn::make('request_logs_count')->label('Requests')->sortable(),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('runtime')->options(Runtime::options()),
                SelectFilter::make('visibility')->options(Visibility::options()),
                TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                Action::make('toggle')
                    ->label(fn (McpServer $record) => $record->is_active ? 'Suspend' : 'Reactivate')
                    ->icon(fn (McpServer $record) => $record->is_active ? 'heroicon-o-pause' : 'heroicon-o-play')
                    ->color(fn (McpServer $record) => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(fn (McpServer $record) => $record->update(['is_active' => ! $record->is_active])),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListAllServers::route('/')];
    }
}
