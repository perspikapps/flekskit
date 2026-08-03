<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages;

use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\CatalogTokenResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\PackagesBrowserWidget;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;

/**
 * A dedicated, step-by-step wizard walking a team through the SynoPkgHub
 * configuration flow for a single repository: choose it, make sure it has
 * been imported, verify the resulting packages, then generate a catalog
 * token.
 *
 * Each resource remains reachable individually via the normal cluster
 * navigation with its usual create/cancel controls; this page sequences
 * the same underlying forms/tables/actions with Prev/Next controls instead.
 * Analytics is deliberately not part of this configuration flow — it stays
 * a standalone page.
 */
class Wizard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationLabel = 'Wizard';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'SynoPkgHub Wizard';

    protected static ?string $cluster = SynoPkgHub::class;

    protected string $view = 'synopkghub::filament.pages.wizard';

    #[Url]
    public int $step = 1;

    /**
     * The repository currently being configured, flowing through steps 1-3.
     */
    #[Url]
    public ?int $repositoryId = null;

    public function mount(): void
    {
        if ($this->repositoryId !== null) {
            return;
        }

        $latest = $this->getExistingRepositories()->first();

        if ($latest) {
            $this->repositoryId = $latest->id;
        }
    }

    /**
     * The current step, clamped to the valid 1-4 range.
     */
    public function getCurrentStep(): int
    {
        return max(1, min(4, $this->step));
    }

    /**
     * @return array<int, array{label: string, description: string, icon: string}>
     */
    public function getSteps(): array
    {
        return [
            1 => [
                'label' => 'Choose Repository',
                'description' => 'Pick an already-tracked repository, or declare a new one.',
                'icon' => 'heroicon-o-code-bracket-square',
            ],
            2 => [
                'label' => 'Trigger Import',
                'description' => 'Make sure releases have been imported for this repository.',
                'icon' => 'heroicon-o-arrow-path',
            ],
            3 => [
                'label' => 'Verify Packages',
                'description' => 'Check the packages detected for this repository.',
                'icon' => 'heroicon-o-rectangle-stack',
            ],
            4 => [
                'label' => 'Catalog Token',
                'description' => 'Generate a token so your NAS can access your catalog.',
                'icon' => 'heroicon-o-key',
            ],
        ];
    }

    /**
     * The repositories already declared by the current team, most recent first.
     *
     * @return Collection<int, PackageGitRepository>
     */
    public function getExistingRepositories(): Collection
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            return new Collection;
        }

        return PackageGitRepository::where('team_id', $tenant->id)
            ->latest()
            ->get();
    }

    /**
     * Select an existing repository as the one being configured, provided it
     * belongs to the current team.
     */
    public function selectRepository(int $id): void
    {
        $tenant = Filament::getTenant();

        $belongsToTeam = $tenant && PackageGitRepository::where('id', $id)
            ->where('team_id', $tenant->id)
            ->exists();

        if ($belongsToTeam) {
            $this->repositoryId = $id;
        }
    }

    /**
     * The repository being configured, provided it belongs to the current
     * team. repositoryId is Url-bound and therefore user-tamperable, so
     * every consumer of the selected repository must go through this method
     * rather than trusting $this->repositoryId directly — it's the only
     * place that re-verifies team ownership on every access.
     */
    public function getSelectedRepository(): ?PackageGitRepository
    {
        $tenant = Filament::getTenant();

        if (! $this->repositoryId || ! $tenant) {
            return null;
        }

        return PackageGitRepository::where('id', $this->repositoryId)
            ->where('team_id', $tenant->id)
            ->first();
    }

    /**
     * The most recent import log for the repository being configured.
     */
    public function getLatestImportLog(): ?ImportLog
    {
        $repository = $this->getSelectedRepository();

        if (! $repository) {
            return null;
        }

        return ImportLog::where('github_repository_id', $repository->id)
            ->latest()
            ->first();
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

        $repository = $this->getSelectedRepository();

        return match ($step) {
            1 => $repository !== null,
            2 => $repository !== null
                && ImportLog::where('github_repository_id', $repository->id)->whereNull('error_message')->exists(),
            3 => $repository !== null
                && Package::where('github_repository_id', $repository->id)->exists(),
            4 => CatalogToken::where('team_id', $tenant->id)->exists(),
            default => true,
        };
    }

    /**
     * Steps 2 and 4 have a single dedicated action gating the bottom
     * Prev/Next bar (trigger import, generate token). Step 1 is a picker
     * (existing repository or "Add Repository") rendered directly in the
     * step content rather than as a single bottom-bar action, and step 3 is
     * purely informational — the user just reviews the detected packages.
     */
    public function stepHasAction(int $step): bool
    {
        return in_array($step, [2, 4], true);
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

        $this->step = min(4, $this->getCurrentStep() + 1);
    }

    public function goToStep(int $step): void
    {
        $this->step = max(1, min(4, $step));
    }

    /**
     * The inline action for step 1: declare a new repository, reusing
     * PackageGitRepositoryResource's own field schema, and immediately
     * select it as the repository being configured.
     */
    public function importAction(): Action
    {
        return Action::make('import')
            ->label('Add Repository')
            ->icon('heroicon-o-plus')
            ->schema(PackageGitRepositoryResource::repositoryFields())
            ->action(function (array $data) {
                $tenant = Filament::getTenant();

                if (! $tenant) {
                    Notification::make()
                        ->title('No team selected')
                        ->danger()
                        ->send();

                    return;
                }

                $repository = PackageGitRepository::create([
                    ...$data,
                    'team_id' => $tenant->id,
                ]);

                $this->repositoryId = $repository->id;

                Notification::make()
                    ->title('Repository added')
                    ->success()
                    ->send();
            });
    }

    /**
     * The inline action for step 2: trigger a backfill import for the
     * repository being configured, reusing PackageGitRepositoryResource's
     * existing "Sync Now" logic as-is.
     */
    public function triggerImportAction(): Action
    {
        return Action::make('triggerImport')
            ->label('Trigger Import')
            ->icon('heroicon-o-arrow-path')
            ->requiresConfirmation()
            ->action(function () {
                $repository = $this->getSelectedRepository();

                if (! $repository) {
                    Notification::make()
                        ->title('No repository selected')
                        ->danger()
                        ->send();

                    return;
                }

                PackageGitRepositoryResource::dispatchSyncJobs($repository);
            });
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
     * @return array<class-string, array<string, mixed>>
     */
    public function getCurrentStepWidgets(): array
    {
        return match ($this->getCurrentStep()) {
            3 => [PackagesBrowserWidget::class => ['repositoryId' => $this->getSelectedRepository()?->id]],
            default => [],
        };
    }

    public function getTokenCount(): int
    {
        return CatalogToken::where('team_id', Filament::getTenant()?->id)->count();
    }
}
