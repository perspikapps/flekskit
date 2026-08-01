<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\CatalogDownloadsOverviewWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\CatalogDownloadsTableWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\PackagesBrowserWidget;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\RepositoriesSyncStatusWidget;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * A dedicated, step-by-step wizard walking a team through the SynoPkgHub
 * setup flow: import a repository, watch it sync, browse the resulting
 * packages, generate a catalog token, then review analytics.
 *
 * Each resource remains reachable individually via the normal cluster
 * navigation with its usual create/cancel controls; this page sequences
 * the same underlying forms/tables/actions with Prev/Next controls instead.
 */
class Workflow extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationLabel = 'Workflow';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'SynoPkgHub Workflow';

    protected static ?string $cluster = SynoPkgHub::class;

    protected string $view = 'synopkghub::filament.pages.workflow';

    #[Url]
    public int $step = 1;

    /**
     * The current step, clamped to the valid 1-5 range.
     */
    public function getCurrentStep(): int
    {
        return max(1, min(5, $this->step));
    }

    /**
     * @return array<int, array{label: string, description: string, icon: string}>
     */
    public function getSteps(): array
    {
        return [
            1 => [
                'label' => 'Import Repositories',
                'description' => 'Pick a GitHub repository to import and start tracking its releases.',
                'icon' => 'heroicon-o-code-bracket-square',
            ],
            2 => [
                'label' => 'Sync Status',
                'description' => 'Manage your tracked repositories and check their sync status.',
                'icon' => 'heroicon-o-arrow-path',
            ],
            3 => [
                'label' => 'Packages',
                'description' => 'Browse the packages retrieved from your tracked repositories.',
                'icon' => 'heroicon-o-rectangle-stack',
            ],
            4 => [
                'label' => 'Catalog Tokens',
                'description' => 'Generate a token so your NAS can access your catalog.',
                'icon' => 'heroicon-o-key',
            ],
            5 => [
                'label' => 'Analytics',
                'description' => 'Review catalog download activity.',
                'icon' => 'heroicon-o-chart-bar',
            ],
        ];
    }

    /**
     * Whether the given step's completion gate has been satisfied.
     */
    public function isStepComplete(int $step): bool
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return false;
        }

        return match ($step) {
            1 => PackageGitRepository::where('team_id', $tenant->id)->exists(),
            2 => ImportLog::where('team_id', $tenant->id)->whereNull('error_message')->exists(),
            3 => Package::whereHas('githubRepository', fn ($query) => $query->where('team_id', $tenant->id))->exists(),
            4 => CatalogToken::where('team_id', $tenant->id)->exists(),
            default => true,
        };
    }

    /**
     * Steps 1 and 4 are gated by a single dedicated action (import / generate
     * token). Steps 2 and 3 are gated by activity performed inside their
     * embedded table instead, so they have no standalone action button.
     */
    public function stepHasAction(int $step): bool
    {
        return in_array($step, [1, 4], true);
    }

    public function goToPreviousStep(): void
    {
        $this->step = max(1, $this->getCurrentStep() - 1);
    }

    public function goToNextStep(): void
    {
        if (! $this->isStepComplete($this->getCurrentStep())) {
            return;
        }

        $this->step = min(5, $this->getCurrentStep() + 1);
    }

    public function goToStep(int $step): void
    {
        $this->step = max(1, min(5, $step));
    }

    /**
     * The inline action for step 1, reusing PackageGitRepositoryResource's
     * own field schema and creation logic.
     */
    public function importAction(): Action
    {
        return PackageGitRepositoryResource::importAction();
    }

    /**
     * The inline action for step 4, reusing CatalogTokenResource's own
     * token-generation action as-is.
     */
    public function generateTokenAction(): Action
    {
        return CatalogTokenResource::generateAction();
    }

    /**
     * The Filament widgets embedded in the current step, reusing each
     * resource's real table definition.
     *
     * @return array<class-string>
     */
    public function getCurrentStepWidgets(): array
    {
        return match ($this->getCurrentStep()) {
            2 => [RepositoriesSyncStatusWidget::class],
            3 => [PackagesBrowserWidget::class],
            5 => [CatalogDownloadsOverviewWidget::class, CatalogDownloadsTableWidget::class],
            default => [],
        };
    }

    public function getRepositoryCount(): int
    {
        return PackageGitRepository::where('team_id', Filament::getTenant()?->id)->count();
    }

    public function getTokenCount(): int
    {
        return CatalogToken::where('team_id', Filament::getTenant()?->id)->count();
    }
}
