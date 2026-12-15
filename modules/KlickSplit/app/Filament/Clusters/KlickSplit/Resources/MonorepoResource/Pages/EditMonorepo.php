<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource;

class EditMonorepo extends EditRecord
{
    protected static string $resource = MonorepoResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // The repository is fixed once registered.
        unset($data['github_repository_id'], $data['team_id']);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('splitAll')
                ->label('Split all')
                ->icon('heroicon-o-arrow-up-tray')
                ->requiresConfirmation()
                ->action(fn () => MonorepoResource::splitAll($this->getRecord())),
            DeleteAction::make(),
        ];
    }
}
