<?php

namespace Modules\Kontext\Filament\Clusters\Kontext\Resources\McpServerResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Kontext\Actions\Gateway\CallTool;
use Modules\Kontext\Enums\ToolHandler;
use Modules\Kontext\Exceptions\JsonRpcException;
use Modules\Kontext\Models\Tool;

/**
 * Built-in tools of a server (read-only cache for container servers).
 */
class ToolsRelationManager extends RelationManager
{
    protected static string $relationship = 'tools';

    public function isReadOnly(): bool
    {
        return $this->getOwnerRecord()->isContainer();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->regex('/^[A-Za-z0-9_.-]{1,64}$/')->maxLength(64),
            TextInput::make('title')->maxLength(120),
            Textarea::make('description')->rows(2)->columnSpanFull(),
            CodeEditor::make('input_schema')
                ->label('Input schema (JSON Schema)')
                ->language(Language::Json)
                ->formatStateUsing(fn ($state) => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : "{\n  \"type\": \"object\",\n  \"properties\": {}\n}")
                ->dehydrateStateUsing(fn (?string $state) => $state ? json_decode($state, true) : null)
                ->rule('json')
                ->columnSpanFull(),
            Select::make('handler_type')
                ->label('Handler')
                ->options([ToolHandler::Static->value => 'Static text', ToolHandler::Http->value => 'HTTP request'])
                ->default(ToolHandler::Static->value)
                ->required()
                ->live(),
            Toggle::make('is_enabled')->label('Enabled')->default(true)->inline(false),
            Section::make('Handler')
                ->statePath('handler_config')
                ->columnSpanFull()
                ->schema([
                    Textarea::make('template')
                        ->helperText('Use {{argument}} placeholders.')
                        ->rows(4)
                        ->visible(fn (Get $get) => $get('../handler_type') === ToolHandler::Static->value),
                    Select::make('method')->options(array_combine($m = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], $m))->default('GET')
                        ->visible(fn (Get $get) => $get('../handler_type') === ToolHandler::Http->value),
                    TextInput::make('url')->placeholder('https://api.example.com/items/{{id}}')
                        ->visible(fn (Get $get) => $get('../handler_type') === ToolHandler::Http->value),
                    KeyValue::make('headers')->helperText('Values support {{argument}} placeholders; stored encrypted.')
                        ->visible(fn (Get $get) => $get('../handler_type') === ToolHandler::Http->value),
                    Textarea::make('body')->rows(4)->helperText('Leave empty to send the arguments as JSON.')
                        ->visible(fn (Get $get) => $get('../handler_type') === ToolHandler::Http->value),
                ]),
        ])->columns(['default' => 1, 'md' => 2]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('description')->limit(60)->wrap()->toggleable(),
                TextColumn::make('handler_type')->label('Handler')->badge(),
                IconColumn::make('is_enabled')->label('Enabled')->boolean(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([
                Action::make('test')
                    ->label('Test')
                    ->icon('heroicon-o-play')
                    ->visible(fn () => ! $this->isReadOnly())
                    ->schema([
                        CodeEditor::make('arguments')->language(Language::Json)->default('{}')->rule('json'),
                    ])
                    ->action(function (Tool $record, array $data) {
                        try {
                            $result = (new CallTool)->handle($this->getOwnerRecord(), $record->name, json_decode($data['arguments'] ?: '{}', true) ?: []);
                            $text = collect($result['content'] ?? [])->pluck('text')->implode("\n");
                            $notification = Notification::make()->title(($result['isError'] ?? false) ? 'Tool returned an error' : 'Tool result')->body(Str::limit($text, 2000));
                            ($result['isError'] ?? false) ? $notification->warning()->send() : $notification->success()->send();
                        } catch (JsonRpcException $e) {
                            Notification::make()->title('Invalid call')->body($e->getMessage().' '.json_encode($e->data))->danger()->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
