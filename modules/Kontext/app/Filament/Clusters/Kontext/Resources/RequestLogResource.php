<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Filament\Clusters\Kontext;
use Modules\Kontext\Filament\Clusters\Kontext\Resources\RequestLogResource\Pages\ListRequestLogs;
use Modules\Kontext\Models\McpServer;
use Modules\Kontext\Models\RequestLog;

/**
 * Read-only request log of the tenant's servers.
 */
class RequestLogResource extends Resource
{
    protected static ?string $model = RequestLog::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static ?string $navigationLabel = 'Request log';

    protected static ?int $navigationSort = 2;

    protected static ?string $cluster = Kontext::class;

    // Logs have no team_id: scope through the server relationship instead.
    protected static bool $isScopedToTenant = false;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('server', fn (Builder $query) => $query->where('team_id', Filament::getTenant()?->getKey()))
            ->with(['server', 'apiKey']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Time')->dateTime()->sortable(),
                TextColumn::make('server.name')->label('Server')->searchable(),
                TextColumn::make('method')->fontFamily('mono')->searchable(),
                TextColumn::make('target')->fontFamily('mono')->placeholder('—')->searchable(),
                TextColumn::make('status')->badge()->color(fn (RequestStatus $state) => match ($state) {
                    RequestStatus::Success => 'success',
                    RequestStatus::Error => 'danger',
                    RequestStatus::Denied => 'warning',
                }),
                TextColumn::make('error_code')->placeholder('—')->toggleable(),
                TextColumn::make('duration_ms')->label('ms')->numeric()->sortable(),
                TextColumn::make('apiKey.name')->label('Key')->placeholder('OAuth / none')->toggleable(),
                TextColumn::make('ip')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('server_id')->label('Server')
                    ->options(fn () => McpServer::where('team_id', Filament::getTenant()?->getKey())->pluck('name', 'id')),
                SelectFilter::make('status')->options(RequestStatus::options()),
                SelectFilter::make('method')->options(array_combine($methods = [
                    'initialize', 'tools/list', 'tools/call', 'resources/list', 'resources/read', 'prompts/list', 'prompts/get',
                ], $methods)),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListRequestLogs::route('/')];
    }
}
