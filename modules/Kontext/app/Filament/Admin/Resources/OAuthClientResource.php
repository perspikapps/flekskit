<?php

namespace Modules\Kontext\Filament\Admin\Resources;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Kontext\Filament\Admin\Resources\OAuthClientResource\Pages\ListOAuthClients;
use Modules\Kontext\Models\OAuthClient;
use Modules\Kontext\Models\OAuthToken;

/**
 * Dynamically registered OAuth clients, with revocation.
 */
class OAuthClientResource extends Resource
{
    protected static ?string $model = OAuthClient::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|\UnitEnum|null $navigationGroup = 'Kontext';

    protected static ?string $navigationLabel = 'OAuth clients';

    protected static ?string $modelLabel = 'OAuth client';

    protected static bool $isScopedToTenant = false;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('client_id')->fontFamily('mono')->copyable()->toggleable(),
                TextColumn::make('redirect_uris')->listWithLineBreaks()->limit(60),
                TextColumn::make('status')->badge()
                    ->state(fn (OAuthClient $record) => $record->isRevoked() ? 'revoked' : 'active')
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('created_at')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Revokes the client and every token issued to it.')
                    ->visible(fn (OAuthClient $record) => ! $record->isRevoked())
                    ->action(function (OAuthClient $record) {
                        $record->forceFill(['revoked_at' => now()])->save();
                        OAuthToken::where('client_id', $record->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListOAuthClients::route('/')];
    }
}
