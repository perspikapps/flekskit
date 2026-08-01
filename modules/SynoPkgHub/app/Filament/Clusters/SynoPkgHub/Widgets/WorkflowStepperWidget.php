<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets;

use Filament\Widgets\Widget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages\CatalogAnalytics;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageResource;

/**
 * Renders the 5-step workflow breadcrumb shared by the "core" SynoPkgHub
 * pages (repository import, sync status, packages, tokens, analytics).
 *
 * Concrete subclasses only need to declare which step they represent by
 * overriding {@see $currentStep}; Import Logs and Settings intentionally
 * do not use this widget, since they sit outside the numbered workflow.
 */
abstract class WorkflowStepperWidget extends Widget
{
    protected string $view = 'synopkghub::filament.widgets.workflow-stepper';

    protected int|string|array $columnSpan = 'full';

    /**
     * The step number (1-5) this page represents in the workflow.
     */
    protected int $currentStep = 1;

    public function getCurrentStep(): int
    {
        return $this->currentStep;
    }

    /**
     * The ordered list of steps making up the SynoPkgHub workflow.
     *
     * @return array<int, array{label: string, description: string, icon: string, url: string}>
     */
    public function getSteps(): array
    {
        return [
            1 => [
                'label' => 'Import Repositories',
                'description' => 'List repositories and import the ones you want tracked',
                'icon' => 'heroicon-o-code-bracket-square',
                'url' => PackageGitRepositoryResource::getUrl('create'),
            ],
            2 => [
                'label' => 'Sync Status',
                'description' => 'Manage your tracked repositories and check sync status',
                'icon' => 'heroicon-o-arrow-path',
                'url' => PackageGitRepositoryResource::getUrl('index'),
            ],
            3 => [
                'label' => 'Packages',
                'description' => 'List and manage the packages available in your catalog',
                'icon' => 'heroicon-o-rectangle-stack',
                'url' => PackageResource::getUrl('index'),
            ],
            4 => [
                'label' => 'Catalog Tokens',
                'description' => 'List and manage the tokens used to access your catalog',
                'icon' => 'heroicon-o-key',
                'url' => CatalogTokenResource::getUrl('index'),
            ],
            5 => [
                'label' => 'Analytics',
                'description' => 'Review catalog download activity',
                'icon' => 'heroicon-o-chart-bar',
                'url' => CatalogAnalytics::getUrl(),
            ],
        ];
    }
}
