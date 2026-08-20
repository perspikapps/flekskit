<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource\Pages;

use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\SynoPkgHub\Actions\RegisterPackageGitRepository;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;

class CreatePackageGitRepository extends CreateRecord
{
    protected static string $resource = PackageGitRepositoryResource::class;

    /**
     * Pre-fill the repository select when arriving from the
     * filament-github-app package's Connections page, which links here with
     * a `github_repository_id` query parameter for a not-yet-declared repo.
     */
    public function mount(): void
    {
        parent::mount();

        if ($repositoryId = request()->integer('github_repository_id')) {
            $this->form->fill(['github_repository_id' => $repositoryId]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $repository = (new RegisterPackageGitRepository)->handle(
            Filament::getTenant()->id,
            $data['github_repository_id'],
            $data['name'] ?? null,
            $data['watch_enabled'] ?? true,
        );

        PackageGitRepositoryResource::syncRepositoryReleases($repository);

        return $repository;
    }
}
