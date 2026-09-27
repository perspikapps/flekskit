<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Static MCP resources of a built-in server.
 */
class ResourcesRelationManager extends RelationManager
{
    protected static string $relationship = 'resources';

    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->isContainer();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('uri')->required()->placeholder('kontext://docs/getting-started')->maxLength(255),
            TextInput::make('name')->required()->maxLength(120),
            TextInput::make('mime_type')->default('text/markdown')->required(),
            Textarea::make('description')->rows(2),
            Textarea::make('content')->rows(10)->columnSpanFull(),
        ])->columns(['default' => 1, 'md' => 2]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('uri')->fontFamily('mono')->searchable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('mime_type')->toggleable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
