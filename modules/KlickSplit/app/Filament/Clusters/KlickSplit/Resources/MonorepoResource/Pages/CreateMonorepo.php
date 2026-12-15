<?php

namespace Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\KlickSplit\Actions\RegisterMonorepo;
use Modules\KlickSplit\Filament\Clusters\KlickSplit\Resources\MonorepoResource;

class CreateMonorepo extends CreateRecord
{
    protected static string $resource = MonorepoResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        abort_unless(
            MonorepoResource::visibleRepositoriesQuery()->whereKey($data['github_repository_id'])->exists(),
            403,
        );

        return app(RegisterMonorepo::class)->handle(Filament::getTenant()->id, (int) $data['github_repository_id'], $data);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
