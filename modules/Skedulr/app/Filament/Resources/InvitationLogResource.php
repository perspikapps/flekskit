<?php

namespace Modules\Skedulr\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Skedulr\Filament\Clusters\Skedulr;
use Modules\Skedulr\Filament\Resources\InvitationLogResource\Pages;
use Modules\Skedulr\Models\InvitationLog;

/**
 * Invitation Log Resource
 *
 * @description Filament resource for viewing calendar invitation processing history
 */
class InvitationLogResource extends Resource
{
    protected static ?string $model = InvitationLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $cluster = Skedulr::class;

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Invitation Logs';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Invitation Details')
                    ->schema([
                        Forms\Components\TextInput::make('uid')
                            ->label('UID')
                            ->disabled(),

                        Forms\Components\TextInput::make('summary')
                            ->label('Event Summary')
                            ->disabled(),

                        Forms\Components\Textarea::make('description')
                            ->label('Description')
                            ->rows(3)
                            ->disabled(),

                        Forms\Components\DateTimePicker::make('event_start')
                            ->label('Event Start')
                            ->disabled(),

                        Forms\Components\DateTimePicker::make('event_end')
                            ->label('Event End')
                            ->disabled(),
                    ])->columns(2),

                Forms\Components\Section::make('Processing Result')
                    ->schema([
                        Forms\Components\Select::make('decision')
                            ->options(InvitationLog::getDecisions())
                            ->disabled(),

                        Forms\Components\Textarea::make('decision_reason')
                            ->label('Decision Reason')
                            ->rows(3)
                            ->disabled(),

                        Forms\Components\KeyValue::make('conflicts')
                            ->label('Detected Conflicts')
                            ->disabled(),
                    ])->columns(1),

                Forms\Components\Section::make('Email Details')
                    ->schema([
                        Forms\Components\TextInput::make('from_email')
                            ->label('From')
                            ->disabled(),

                        Forms\Components\TextInput::make('to_email')
                            ->label('To')
                            ->disabled(),

                        Forms\Components\Toggle::make('response_sent')
                            ->label('Response Sent')
                            ->disabled(),

                        Forms\Components\DateTimePicker::make('response_sent_at')
                            ->label('Response Sent At')
                            ->disabled(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('summary')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->description(fn(InvitationLog $record): string => 
                        "From: {$record->from_email}"
                    ),

                Tables\Columns\TextColumn::make('event_start')
                    ->label('Event Time')
                    ->dateTime()
                    ->sortable()
                    ->description(fn(InvitationLog $record): string => 
                        $record->event_end->format('Y-m-d H:i')
                    ),

                Tables\Columns\BadgeColumn::make('decision')
                    ->label('Decision')
                    ->colors([
                        'success' => InvitationLog::DECISION_ACCEPTED,
                        'danger' => InvitationLog::DECISION_DECLINED,
                        'warning' => InvitationLog::DECISION_ERROR,
                    ]),

                Tables\Columns\TextColumn::make('decision_reason')
                    ->label('Reason')
                    ->limit(50)
                    ->tooltip(function (Tables\Columns\TextColumn $column): ?string {
                        $state = $column->getState();
                        return strlen($state) > 50 ? $state : null;
                    }),

                Tables\Columns\IconColumn::make('response_sent')
                    ->boolean()
                    ->label('Response Sent'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Processed At')
                    ->dateTime()
                    ->sortable()
                    ->since(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('decision')
                    ->options(InvitationLog::getDecisions())
                    ->label('Decision'),

                Tables\Filters\Filter::make('response_sent')
                    ->label('Response Sent')
                    ->query(fn($query) => $query->where('response_sent', true)),

                Tables\Filters\Filter::make('has_conflicts')
                    ->label('Has Conflicts')
                    ->query(fn($query) => $query->whereNotNull('conflicts')),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until Date'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when(
                                $data['from'],
                                fn($query, $date) => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn($query, $date) => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                
                Tables\Actions\Action::make('resend_response')
                    ->label('Resend Response')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn(InvitationLog $record) => !$record->response_sent)
                    ->action(function (InvitationLog $record) {
                        $action = new \Modules\Skedulr\Actions\SendInvitationResponse();
                        try {
                            $action->handle(['invitation_log' => $record]);
                            \Filament\Notifications\Notification::make()
                                ->title('Response sent successfully')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()
                                ->title('Failed to send response')
                                ->danger()
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvitationLogs::route('/'),
            'view' => Pages\ViewInvitationLog::route('/{record}'),
        ];
    }
}
