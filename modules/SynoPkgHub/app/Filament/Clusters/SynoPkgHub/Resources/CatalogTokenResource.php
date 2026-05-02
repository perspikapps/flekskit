<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource\Pages\ListCatalogTokens;
use Modules\SynoPkgHub\Models\CatalogToken;

class CatalogTokenResource extends Resource
{
    protected static ?string $model = CatalogToken::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * Scoping is handled manually in getEloquentQuery() so we can apply
     * user-level restrictions on top of the tenant filter.
     */
    protected static bool $isScopedToTenant = false;

    protected static ?string $navigationLabel = 'Catalog Tokens';

    protected static ?string $modelLabel = 'Catalog Token';

    protected static ?string $pluralModelLabel = 'Catalog Tokens';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Label')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Created By')
                    ->placeholder('—')
                    ->sortable()
                    ->visible(fn () => Filament::getTenant()?->user_id === Auth::id()),

                TextColumn::make('last_used_at')
                    ->label('Last Used')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->label('Revoke')
                    ->modalHeading('Revoke Token')
                    ->modalDescription('This token will stop working immediately. This action cannot be undone.'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label('Revoke Selected')
                    ->modalHeading('Revoke Selected Tokens'),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No catalog tokens yet')
            ->emptyStateDescription('Generate a token to use SynoPkgHub as a Synology package source.');
    }

    /**
     * Scope the query to the current tenant:
     * – Team owners see all tokens for their team.
     * – Regular members see only their own tokens.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $tenant = Filament::getTenant();
        $user = Auth::user();

        if (! $tenant) {
            return $query->whereRaw('1 = 0');
        }

        $query->where('synopkg_catalog_tokens.team_id', $tenant->id);

        if ($tenant->user_id !== $user->id) {
            $query->where('synopkg_catalog_tokens.user_id', $user->id);
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCatalogTokens::route('/'),
        ];
    }
}
