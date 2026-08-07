<?php

use Filament\Facades\Filament;
use Modules\SynoPkgHub\Filament\Admin\Resources\CatalogGrantResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Tests\TestCase;

uses(TestCase::class);

it('does not register the tenant-scoped SynoPkgHub cluster or its resources on the admin panel', function () {
    $adminPanel = Filament::getPanel('admin');

    expect($adminPanel->getClusters())->not->toContain(SynoPkgHub::class)
        ->and($adminPanel->getResources())->not->toContain(PackageGitRepositoryResource::class);
});

it('still registers CatalogGrantResource on the admin panel', function () {
    $adminPanel = Filament::getPanel('admin');

    expect($adminPanel->getResources())->toContain(CatalogGrantResource::class);
});

it('registers the tenant-scoped SynoPkgHub cluster and its resources on the app panel', function () {
    $appPanel = Filament::getPanel('app');

    expect($appPanel->getClusters())->toContain(SynoPkgHub::class)
        ->and($appPanel->getResources())->toContain(PackageGitRepositoryResource::class);
});
