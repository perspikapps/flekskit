<?php

namespace Modules\Reflekt\Filament\Clusters\Reflekt\Resources;

use Modules\Reflekt\Filament\Clusters\Reflekt;
use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\TaskResource\Pages;
use Modules\Reflekt\Filament\Clusters\Reflekt\Resources\TaskResource\RelationManagers;
use Modules\Reflekt\Models\Task;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Filters\TrashedFilter;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    
    protected static ?string $navigationLabel = 'Tasks';
    
    protected static ?string $modelLabel = 'Task';
    
    protected static ?string $pluralModelLabel = 'Tasks';

    protected static ?string $cluster = Reflekt::class;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Task Structure')
                    ->description('Define the actionable task following: [Verb] [Outcome] to [Objective]')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Full Task Title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->helperText('Format: [Verb] [Outcome] to [Objective]'),
                        Forms\Components\TextInput::make('verb')
                            ->label('Verb (Action)')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Infinite verb form (e.g., Implement, Design, Create)'),
                        Forms\Components\Textarea::make('outcome')
                            ->label('Outcome (Deliverable)')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Immediate deliverable or concrete result'),
                        Forms\Components\Textarea::make('objective')
                            ->label('Objective (Goal)')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Long-term goal being pursued'),
                        Forms\Components\Textarea::make('context')
                            ->label('Context (3-5 lines)')
                            ->required()
                            ->rows(5)
                            ->columnSpanFull()
                            ->helperText('Clarify scope, importance, and success criteria. No sub-steps or procedures.'),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Status & Relationships')
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                'candidate' => 'Candidate',
                                'selected' => 'Selected',
                            ])
                            ->required()
                            ->default('candidate'),
                        Forms\Components\Select::make('session_id')
                            ->label('Session')
                            ->relationship('session', 'session_identifier')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('parent_task_id')
                            ->label('Parent Task')
                            ->relationship('parentTask', 'title')
                            ->searchable()
                            ->preload(),
                    ])
                    ->columns(3),
                
                Forms\Components\Section::make('Metadata')
                    ->description('Link convergence and matching information')
                    ->schema([
                        Forms\Components\TextInput::make('link_convergence_count')
                            ->label('Link Convergence Count')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->helperText('Number of incoming hierarchy links'),
                        Forms\Components\DateTimePicker::make('last_linked_at')
                            ->label('Last Linked At')
                            ->disabled(),
                    ])
                    ->columns(2)
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Task Title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->limit(60),
                Tables\Columns\TextColumn::make('verb')
                    ->label('Verb')
                    ->searchable()
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->searchable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'candidate' => 'warning',
                        'selected' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('link_convergence_count')
                    ->label('Convergence')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state >= 30 => 'success',
                        $state >= 10 => 'warning',
                        default => 'gray',
                    })
                    ->tooltip(fn (Task $record): string => $record->getConvergenceConfidence()),
                Tables\Columns\TextColumn::make('session.session_identifier')
                    ->label('Session')
                    ->sortable()
                    ->toggleable()
                    ->limit(20),
                Tables\Columns\TextColumn::make('parentTask.title')
                    ->label('Parent Task')
                    ->sortable()
                    ->toggleable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('last_linked_at')
                    ->label('Last Linked')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->since(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Created By')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Updated')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'candidate' => 'Candidate',
                        'selected' => 'Selected',
                    ]),
                Tables\Filters\Filter::make('high_convergence')
                    ->label('High Convergence (30+)')
                    ->query(fn (Builder $query): Builder => $query->where('link_convergence_count', '>=', 30)),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('link_convergence_count', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            'view' => Pages\ViewTask::route('/{record}'),
            'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }
    
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
