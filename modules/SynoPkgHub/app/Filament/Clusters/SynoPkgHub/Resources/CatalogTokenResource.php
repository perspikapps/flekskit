<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource\Pages\ListCatalogTokens;
use Modules\SynoPkgHub\Models\CatalogToken;

/**
 * Filament resource for managing per-team Synology catalog access tokens.
 *
 * Tokens are created via a "Generate" header action that shows the plaintext
 * value exactly once; only its SHA-256 hash is ever persisted. Revoking a
 * token (the standard delete actions, relabelled) soft-deletes it, which
 * immediately invalidates it against the catalog endpoint.
 */
class CatalogTokenResource extends Resource
{
    /**
     * The model associated with this resource.
     */
    protected static ?string $model = CatalogToken::class;

    /**
     * The navigation icon for this resource.
     */
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    /**
     * The navigation label for this resource.
     */
    protected static ?string $navigationLabel = 'Catalog Tokens';

    /**
     * The model label for this resource.
     */
    protected static ?string $modelLabel = 'Catalog Token';

    /**
     * The navigation sort order.
     */
    protected static ?int $navigationSort = 4;

    /**
     * The cluster this resource belongs to.
     */
    protected static ?string $cluster = SynoPkgHub::class;

    /**
     * Scope this resource to the current team tenant via the team_id column.
     */
    protected static bool $isScopedToTenant = true;

    /**
     * The tenant ownership column for automatic scoping.
     */
    protected static ?string $tenantOwnershipRelationshipName = 'team';

    /**
     * Further restrict non-owner team members to only the tokens they
     * personally generated; owners see every token for the team.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! static::isOwner()) {
            $query->where('user_id', Auth::id());
        }

        return $query;
    }

    /**
     * Determine whether the current user is the owner of the current tenant.
     */
    protected static function isOwner(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant && $tenant->user_id === Auth::id();
    }

    /**
     * No form — tokens are generated via the header action, not a form page.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    /**
     * Define the table schema for listing catalog tokens.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Created By')
                    ->visible(fn () => static::isOwner())
                    ->placeholder('—'),

                TextColumn::make('last_used_at')
                    ->label('Last Used')
                    ->dateTime()
                    ->placeholder('Never')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                DeleteAction::make()
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->modalHeading('Revoke catalog token')
                    ->modalDescription('Revoking this token immediately invalidates it. Any NAS using it will stop receiving catalog updates.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Revoke')
                        ->icon('heroicon-o-no-symbol')
                        ->modalHeading('Revoke catalog tokens'),
                ]),
            ]);
    }

    /**
     * The header action used to generate a new catalog token.
     */
    public static function generateAction(): Action
    {
        return Action::make('generate')
            ->label('Generate Token')
            ->icon('heroicon-o-plus')
            ->schema([
                TextInput::make('name')
                    ->label('Name')
                    ->placeholder('e.g. Office NAS')
                    ->required()
                    ->maxLength(255),
            ])
            ->action(function (array $data) {
                $tenant = Filament::getTenant();
                $plainToken = CatalogToken::generateToken();

                CatalogToken::create([
                    'team_id' => $tenant->id,
                    'user_id' => Auth::id(),
                    'name' => $data['name'],
                    'token_hash' => CatalogToken::hashToken($plainToken),
                ]);

                $catalogUrl = route('synopkghub.synopkg.catalog', ['token' => $plainToken]);

                Notification::make()
                    ->title('Catalog token generated')
                    ->body("This token will only be shown once - copy it now.\n\nToken: {$plainToken}\n\nCatalog URL: {$catalogUrl}")
                    ->success()
                    ->persistent()
                    ->send();
            });
    }

    /**
     * Get the pages available for this resource.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCatalogTokens::route('/'),
        ];
    }

    /**
     * No dedicated create page — tokens are generated via the header action.
     */
    public static function canCreate(): bool
    {
        return false;
    }
}
