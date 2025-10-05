<?php

namespace Modules\Skedulr\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Skedulr\Filament\Clusters\Skedulr;
use Modules\Skedulr\Filament\Resources\ExternalCalendarResource\Pages;
use Modules\Skedulr\Models\ExternalCalendar;

/**
 * External Calendar Resource
 *
 * @description Filament resource for managing external iCal calendar subscriptions
 */
class ExternalCalendarResource extends Resource
{
    protected static ?string $model = ExternalCalendar::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';

    protected static ?string $cluster = Skedulr::class;

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Calendar Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Calendar Name'),

                        Forms\Components\TextInput::make('ical_url')
                            ->required()
                            ->url()
                            ->label('iCal Feed URL')
                            ->helperText('Enter the URL of the iCal feed to subscribe to'),

                        Forms\Components\ColorPicker::make('color')
                            ->label('Display Color')
                            ->default('#3B82F6'),

                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Owner'),
                    ])->columns(2),

                Forms\Components\Section::make('Synchronization Settings')
                    ->schema([
                        Forms\Components\Select::make('sync_frequency')
                            ->options(ExternalCalendar::getSyncFrequencies())
                            ->required()
                            ->default(ExternalCalendar::SYNC_HOURLY)
                            ->label('Sync Frequency')
                            ->helperText('How often to synchronize this calendar'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Active')
                            ->default(true)
                            ->helperText('Enable or disable synchronization for this calendar'),
                    ])->columns(2),

                Forms\Components\Section::make('Authentication (Optional)')
                    ->schema([
                        Forms\Components\TextInput::make('auth_username')
                            ->label('Username')
                            ->helperText('Leave empty if authentication is not required'),

                        Forms\Components\TextInput::make('auth_password')
                            ->label('Password')
                            ->password()
                            ->dehydrateStateUsing(fn($state) => $state ? encrypt($state) : null)
                            ->helperText('Password will be encrypted'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->description(fn(ExternalCalendar $record): string => $record->ical_url),

                Tables\Columns\ColorColumn::make('color')
                    ->label('Color'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Owner')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('sync_frequency')
                    ->label('Frequency')
                    ->colors([
                        'gray' => ExternalCalendar::SYNC_MANUAL,
                        'info' => ExternalCalendar::SYNC_HOURLY,
                        'success' => ExternalCalendar::SYNC_DAILY,
                    ]),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),

                Tables\Columns\TextColumn::make('last_synced_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Last Synced')
                    ->description(fn(ExternalCalendar $record): ?string => 
                        $record->next_sync_at ? "Next: {$record->next_sync_at->diffForHumans()}" : null
                    ),

                Tables\Columns\TextColumn::make('events_count')
                    ->counts('events')
                    ->label('Events')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('sync_failure_count')
                    ->label('Failures')
                    ->colors([
                        'success' => 0,
                        'warning' => fn($state) => $state > 0 && $state < 3,
                        'danger' => fn($state) => $state >= 3,
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->options([
                        1 => 'Active',
                        0 => 'Inactive',
                    ])
                    ->label('Status'),

                Tables\Filters\SelectFilter::make('sync_frequency')
                    ->options(ExternalCalendar::getSyncFrequencies())
                    ->label('Frequency'),

                Tables\Filters\Filter::make('has_errors')
                    ->query(fn($query) => $query->where('sync_failure_count', '>', 0))
                    ->label('Has Errors'),
            ])
            ->actions([
                Tables\Actions\Action::make('sync')
                    ->label('Sync Now')
                    ->icon('heroicon-o-arrow-path')
                    ->action(function (ExternalCalendar $record) {
                        $action = new \Modules\Skedulr\Actions\SyncExternalCalendar();
                        try {
                            $result = $action->handle(['calendar' => $record]);
                            \Filament\Notifications\Notification::make()
                                ->title('Calendar synced successfully')
                                ->success()
                                ->body("Processed {$result['statistics']['processed']} events")
                                ->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Sync failed')
                                ->danger()
                                ->body($e->getMessage())
                                ->send();
                        }
                    })
                    ->requiresConfirmation(),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    
                    Tables\Actions\BulkAction::make('sync_selected')
                        ->label('Sync Selected')
                        ->icon('heroicon-o-arrow-path')
                        ->action(function ($records) {
                            $action = new \Modules\Skedulr\Actions\SyncExternalCalendar();
                            $success = 0;
                            $failed = 0;

                            foreach ($records as $calendar) {
                                try {
                                    $action->handle(['calendar' => $calendar]);
                                    $success++;
                                } catch (\Exception $e) {
                                    $failed++;
                                }
                            }

                            \Filament\Notifications\Notification::make()
                                ->title('Sync completed')
                                ->body("Success: {$success}, Failed: {$failed}")
                                ->send();
                        })
                        ->requiresConfirmation(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExternalCalendars::route('/'),
            'create' => Pages\CreateExternalCalendar::route('/create'),
            'edit' => Pages\EditExternalCalendar::route('/{record}/edit'),
        ];
    }
}
