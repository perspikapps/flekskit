<?php

namespace Modules\Adikt\Filament\Clusters\Adikt\Resources;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Adikt\Filament\Clusters\Adikt;
use Modules\Adikt\Models\Ad;
use Modules\Adikt\Filament\Clusters\Adikt\Resources\AdResource\Pages;

class AdResource extends Resource
{
    protected static ?string $model = Ad::class;

    protected static ?string $cluster = Adikt::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static bool $isScopedToTenant = true;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Ad Information')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('banner_path')
                            ->label('Banner Image')
                            ->image()
                            ->directory('ads/banners')
                            ->required(),
                        Forms\Components\TextInput::make('link')
                            ->url()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->maxLength(1000)
                            ->rows(3),
                    ])->columns(2),
                Forms\Components\Section::make('Targeting & Status')
                    ->schema([
                        Forms\Components\TagsInput::make('tags')
                            ->suggestions(config('adikt.default_tags', []))
                            ->placeholder('Add tags for targeting'),
                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'published' => 'Published',
                                'archived' => 'Archived',
                            ])
                            ->required()
                            ->default('draft'),
                        Forms\Components\DateTimePicker::make('start_date')
                            ->label('Start Date (Optional)')
                            ->native(false),
                        Forms\Components\DateTimePicker::make('end_date')
                            ->label('End Date (Optional)')
                            ->native(false)
                            ->after('start_date'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('banner_path')
                    ->label('Banner')
                    ->square(),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('link')
                    ->limit(40)
                    ->copyable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'secondary' => 'draft',
                        'success' => 'published',
                        'danger' => 'archived',
                    ]),
                Tables\Columns\TextColumn::make('tags')
                    ->badge()
                    ->separator(','),
                Tables\Columns\TextColumn::make('impressions_count')
                    ->counts('impressions')
                    ->label('Views'),
                Tables\Columns\TextColumn::make('start_date')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListAds::route('/'),
            'create' => Pages\CreateAd::route('/create'),
            'edit' => Pages\EditAd::route('/{record}/edit'),
        ];
    }
}
