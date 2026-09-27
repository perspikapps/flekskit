<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Prompt templates of a built-in server.
 */
class PromptsRelationManager extends RelationManager
{
    protected static string $relationship = 'prompts';

    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->isContainer();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->regex('/^[A-Za-z0-9_.-]{1,64}$/'),
            Textarea::make('description')->rows(2),
            Repeater::make('arguments')
                ->columns(['default' => 1, 'md' => 3])
                ->defaultItems(0)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')->required(),
                    TextInput::make('description'),
                    Toggle::make('required')->inline(false),
                ]),
            Textarea::make('template')->rows(8)->helperText('Use {{argument}} placeholders.')->columnSpanFull(),
        ])->columns(['default' => 1, 'md' => 2]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->fontFamily('mono')->searchable(),
                TextColumn::make('description')->limit(60)->wrap(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
