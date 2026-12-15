<?php

namespace Modules\Fiskal\Filament\Clusters\Fiskal\Resources;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\Fiskal\Actions\DeleteCountry;
use Modules\Fiskal\Filament\Clusters\Fiskal as FiskalCluster;
use Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource\Pages\CreateCountry;
use Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource\Pages\EditCountry;
use Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource\Pages\ListCountries;
use Modules\Fiskal\Models\Country;
use Modules\Fiskal\Rules\VividColor;
use RuntimeException;

/**
 * Country setup.
 *
 * The row order is not decoration: it is the calendar's tap cycle, which is why
 * the table is dragged rather than sorted.
 */
class CountryResource extends Resource
{
    protected static ?string $model = Country::class;

    protected static ?string $cluster = FiskalCluster::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-flag';

    protected static ?string $navigationLabel = 'Countries';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Country')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('iso_code')
                            ->label('ISO code')
                            ->required()
                            ->length(2)
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->dehydrateStateUsing(fn (string $state): string => strtoupper($state))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $state, callable $set): void {
                                $preset = config('fiskal.fiscal_year_presets')[strtoupper($state)] ?? null;

                                if ($preset !== null) {
                                    $set('fiscal_year_start_day', $preset['day']);
                                    $set('fiscal_year_start_month', $preset['month']);
                                }
                            })
                            ->helperText('Entering a known ISO code fills in that country\'s fiscal year start.'),
                    ]),

                    ColorPicker::make('color')
                        ->required()
                        ->rules([new VividColor])
                        ->rule(fn (?Country $record): mixed => Rule::unique('fiskal_countries', 'color')
                            ->where('user_id', Auth::id())
                            ->ignore($record?->getKey()))
                        ->validationMessages([
                            'unique' => 'Another country already uses this colour.',
                        ])
                        ->helperText('Grey is reserved for days you have not defined yet, and no two countries may share a colour.'),
                ])
                ->columns(1),

            Section::make('Fiscal year')
                ->description('Presets: France 01/01 · United Kingdom 06/04 · Australia 01/07 · United States 01/01')
                ->schema([
                    Grid::make(3)->schema([
                        Select::make('fiscal_year_start_day')
                            ->label('Start day')
                            ->options(array_combine(range(1, 31), range(1, 31)))
                            ->default(1)
                            ->required()
                            ->disabled(fn (?Country $record): bool => $record !== null && $record->closures()->exists())
                            ->helperText(fn (?Country $record): ?string => $record !== null && $record->closures()->exists()
                                ? 'Locked: this country has closed fiscal periods.'
                                : null),

                        Select::make('fiscal_year_start_month')
                            ->label('Start month')
                            ->options(collect(range(1, 12))->mapWithKeys(fn (int $month): array => [
                                $month => \DateTime::createFromFormat('!m', (string) $month)->format('F'),
                            ])->all())
                            ->default(1)
                            ->required()
                            ->disabled(fn (?Country $record): bool => $record !== null && $record->closures()->exists()),

                        TextInput::make('max_days_per_fiscal_year')
                            ->label('Maximum days per fiscal year')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(366)
                            ->placeholder('No limit')
                            ->helperText('For example 183. Leave empty if this country has no day limit.'),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ColorColumn::make('color')->label(''),

                TextColumn::make('name')
                    ->searchable()
                    ->description(fn (Country $record): string => $record->iso_code),

                TextColumn::make('fiscal_year_start_day')
                    ->label('Fiscal year starts')
                    ->formatStateUsing(fn (Country $record): string => sprintf(
                        '%02d/%02d',
                        $record->fiscal_year_start_day,
                        $record->fiscal_year_start_month,
                    )),

                TextColumn::make('max_days_per_fiscal_year')
                    ->label('Maximum')
                    ->placeholder('No limit'),
            ])
            ->recordActions([
                EditAction::make(),
                self::deleteAction(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->emptyStateHeading('No countries yet')
            ->emptyStateDescription('Add at least two countries to start recording where your days are spent.');
    }

    /**
     * Deleting a country is never silent about its days: they are either moved
     * to another country or reset to Grey, and the choice is made here.
     */
    private static function deleteAction(): Action
    {
        return Action::make('delete')
            ->label('Delete')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (Country $record): string => "Delete {$record->name}")
            ->modalDescription(fn (Country $record): string => $record->dayEntries()->count() > 0
                ? "This country holds {$record->dayEntries()->count()} recorded days. Choose what happens to them."
                : 'This country holds no recorded days.')
            ->schema(fn (Country $record): array => $record->dayEntries()->count() > 0
                ? [
                    Select::make('reassign_to')
                        ->label('Its recorded days')
                        ->options(fn (): array => Country::query()
                            ->forUser((int) $record->user_id)
                            ->whereKeyNot($record->getKey())
                            ->pluck('name', 'id')
                            ->all())
                        ->placeholder('Reset them to Grey (undefined)')
                        ->helperText('Leave empty to reset those days to Grey.'),
                ]
                : [])
            ->action(function (Country $record, array $data): void {
                try {
                    app(DeleteCountry::class)->handle($record, $data['reassign_to'] ?? null);

                    Notification::make()->title("{$record->name} deleted")->success()->send();
                } catch (RuntimeException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();
                }
            });
    }

    /**
     * @return Builder<Country>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', Auth::id());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCountries::route('/'),
            'create' => CreateCountry::route('/create'),
            'edit' => EditCountry::route('/{record}/edit'),
        ];
    }
}
