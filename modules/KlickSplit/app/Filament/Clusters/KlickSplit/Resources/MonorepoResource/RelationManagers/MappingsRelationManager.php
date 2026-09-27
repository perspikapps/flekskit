<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\KlickSplit\Actions\DispatchSync;
use Modules\KlickSplit\Actions\SaveMapping;
use Modules\KlickSplit\Enums\Direction;
use Modules\KlickSplit\Enums\Trigger;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource;
use Modules\KlickSplit\Models\Mapping;

/**
 * Directory → repository mappings of a monorepo, with manual sync actions.
 */
class MappingsRelationManager extends RelationManager
{
    protected static string $relationship = 'mappings';

    protected static ?string $title = 'Mappings';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('path')
                ->label('Directory')
                ->placeholder('packages/my-package')
                ->required()
                ->maxLength(255),
            Select::make('target_repository_id')
                ->label('Target repository')
                ->options(fn () => MonorepoResource::visibleRepositoriesQuery()->pluck('full_name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('target_branch')
                ->label('Target branch')
                ->default('main')
                ->required()
                ->maxLength(255),
            Select::make('direction')
                ->options(collect(Direction::cases())->mapWithKeys(fn (Direction $direction) => [$direction->value => $direction->getLabel()]))
                ->default(Direction::Both->value)
                ->required(),
            TagsInput::make('exclude_paths')
                ->label('Excluded paths')
                ->helperText('Patterns never copied between repositories and kept as they are on each side (e.g. .* for dotfiles).')
                ->default(['.*']),
            Toggle::make('enabled')
                ->default(true),
        ])->columns(['default' => 1, 'md' => 2]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('path')
            ->columns([
                TextColumn::make('path')
                    ->label('Directory')
                    ->searchable(),
                TextColumn::make('targetRepository.full_name')
                    ->label('Target')
                    ->description(fn (Mapping $record) => $record->target_branch),
                TextColumn::make('direction')
                    ->badge()
                    ->formatStateUsing(fn (Direction $state) => $state->getLabel())
                    ->visibleFrom('md'),
                TextColumn::make('last_split_sha')
                    ->label('Last split')
                    ->limit(8)
                    ->fontFamily('mono')
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                TextColumn::make('last_merged_sha')
                    ->label('Last merge')
                    ->limit(8)
                    ->fontFamily('mono')
                    ->placeholder('—')
                    ->visibleFrom('lg'),
                IconColumn::make('enabled')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data) => $this->save($data)),
            ])
            ->recordActions([
                Action::make('split')
                    ->label('Split now')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn (Mapping $record) => $record->direction->splits())
                    ->requiresConfirmation()
                    ->action(fn (Mapping $record) => $this->sync($record, Direction::Split)),
                Action::make('merge')
                    ->label('Merge back now')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (Mapping $record) => $record->direction->merges())
                    ->requiresConfirmation()
                    ->action(fn (Mapping $record) => $this->sync($record, Direction::Merge)),
                EditAction::make()
                    ->using(fn (Mapping $record, array $data) => $this->save($data, $record)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function save(array $data, ?Mapping $mapping = null): Model
    {
        abort_unless(
            MonorepoResource::visibleRepositoriesQuery()->whereKey($data['target_repository_id'])->exists(),
            403,
        );

        return app(SaveMapping::class)->handle($this->getOwnerRecord(), $data, $mapping);
    }

    protected function sync(Mapping $mapping, Direction $direction): void
    {
        app(DispatchSync::class)->handle($mapping, $direction, Trigger::Manual);

        Notification::make()
            ->title($direction === Direction::Split ? 'Split queued' : 'Merge back queued')
            ->success()
            ->send();
    }
}
