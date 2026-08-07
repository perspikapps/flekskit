<?php

namespace Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Pages;

use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Modules\SynoPkgHub\Actions\BuildCatalogAccessLink;
use Modules\SynoPkgHub\Actions\GenerateCatalogToken;
use Modules\SynoPkgHub\Actions\RegisterPackageGitRepository;
use Modules\SynoPkgHub\Actions\SyncRepositoryReleases;
use Modules\SynoPkgHub\Exceptions\GithubFetchException;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Resources\PackageGitRepositoryResource;
use Modules\SynoPkgHub\Filament\Clusters\SynoPkgHub\Widgets\PackagesBrowserWidget;
use Modules\SynoPkgHub\Models\CatalogToken;
use Modules\SynoPkgHub\Models\ImportLog;
use Modules\SynoPkgHub\Models\Package;
use Modules\SynoPkgHub\Models\PackageGitRepository;
use Perspikapps\LaravelGithubApp\Facades\GithubApp;
use Perspikapps\LaravelGithubApp\Models\GithubApp as GithubAppModel;
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

/**
 * A dedicated, step-by-step wizard walking a team through the SynoPkgHub
 * configuration flow end to end: connect GitHub, select a repository and
 * configure automated watching, review the imported catalog, then generate
 * a Synology-ready catalog token.
 *
 * Every step's primary action is collected inline in the step content —
 * never behind a modal — so the happy path never requires more than the
 * Connect/Import/Generate button already on screen. Each resource remains
 * reachable individually via the normal cluster navigation for later edits;
 * this page just sequences the same underlying forms/actions with
 * Prev/Next controls.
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
     * The repository currently being configured, flowing through steps 2-3.
     */
    #[Url]
    public ?int $repositoryId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $repositoryFormData = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $tokenFormData = [];

    /**
     * The plaintext token just generated in step 4, shown inline exactly once.
     */
    public ?string $revealedToken = null;

    /**
     * The catalog URL for the token just generated in step 4.
     */
    public ?string $revealedCatalogUrl = null;

    /**
     * Whether step 2 should poll for the triggered import to complete.
     *
     * Only true once the user has explicitly triggered an import this visit -
     * never derived from ambient "a repository happens to be selected and its
     * import isn't done" state, because mount() may auto-select a team's most
     * recent (still-importing) repository even while the user is filling in
     * the form to declare a different one. Polling while that form is on
     * screen re-renders the whole component on every tick and can wipe an
     * unsubmitted Select pick before the user gets to submit it.
     */
    public bool $watchingImport = false;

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
                'label' => 'Connect GitHub',
                'description' => 'Authorise a GitHub App so its repositories become available to import.',
                'icon' => 'heroicon-o-link',
            ],
            2 => [
                'label' => 'Select Repository & Watch',
                'description' => 'Pick or declare a repository, import its releases, and choose whether to watch it automatically.',
                'icon' => 'heroicon-o-code-bracket-square',
            ],
            3 => [
                'label' => 'Browse Catalog',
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
     * The GitHub Apps visible to the current tenant, for step 1's "Connect" buttons.
     *
     * pluck() always returns a base Support Collection, even when plucking
     * related Eloquent models off an Eloquent Collection — hence the
     * distinct return type from getExistingRepositories().
     *
     * @return SupportCollection<int, GithubAppModel>
     */
    public function getVisibleGithubApps(): SupportCollection
    {
        $tenantId = Filament::getTenant()?->id;

        if (! $tenantId) {
            return new SupportCollection;
        }

        return GithubAppVisibility::query()
            ->where('tenant_id', $tenantId)
            ->where('enabled', true)
            ->with('githubApp')
            ->get()
            ->pluck('githubApp');
    }

    /**
     * Generate the OAuth URL for a given app so the user can (re-)connect it.
     */
    public function getConnectUrl(GithubAppModel $app): string
    {
        try {
            return GithubApp::getAuthorizationUrl($app->id);
        } catch (\Throwable) {
            return '#';
        }
    }

    /**
     * How many GitHub App repositories are available to declare, across every
     * connection the current tenant has authorised.
     */
    public function getConnectedRepositoriesCount(): int
    {
        return PackageGitRepositoryResource::visibleGithubRepositoriesQuery()->count();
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
            1 => $this->getConnectedRepositoriesCount() > 0,
            2 => $repository !== null
                && ImportLog::where('github_repository_id', $repository->id)->whereNull('error_message')->exists(),
            3 => $repository !== null
                && Package::where('github_repository_id', $repository->id)->exists(),
            4 => CatalogToken::where('team_id', $tenant->id)->exists(),
            default => true,
        };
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
     * The inline form for step 2: declare (or re-declare) a repository from
     * the GitHub App repositories available to the current tenant, reusing
     * PackageGitRepositoryResource's own field schema.
     */
    public function repositoryForm(Schema $schema): Schema
    {
        return $schema
            ->components(PackageGitRepositoryResource::repositoryFields())
            ->statePath('repositoryFormData');
    }

    /**
     * The inline form for step 4: name the catalog token about to be generated.
     */
    public function tokenForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->placeholder('e.g. Office NAS')
                    ->required()
                    ->maxLength(255),
            ])
            ->statePath('tokenFormData');
    }

    /**
     * @return array<string, Schema>
     */
    protected function getForms(): array
    {
        return [
            'repositoryForm' => $this->repositoryForm($this->makeForm()),
            'tokenForm' => $this->tokenForm($this->makeForm()),
        ];
    }

    /**
     * Step 2's primary action: declare the selected GitHub App repository for
     * this team and select it as the repository being configured.
     */
    public function registerRepository(): void
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            Notification::make()->title('No team selected')->danger()->send();

            return;
        }

        $data = $this->repositoryForm->getState();

        $repository = (new RegisterPackageGitRepository)->handle(
            $tenant->id,
            $data['github_repository_id'],
            $data['name'] ?? null,
            $data['watch_enabled'] ?? true,
        );

        $this->repositoryId = $repository->id;

        Notification::make()->title('Repository connected')->success()->send();
    }

    /**
     * Step 2's secondary action: trigger a backfill import for the
     * repository being configured.
     */
    public function triggerImport(): void
    {
        $repository = $this->getSelectedRepository();

        if (! $repository) {
            Notification::make()->title('No repository selected')->danger()->send();

            return;
        }

        try {
            (new SyncRepositoryReleases)->handle($repository, 'manual');

            $this->watchingImport = true;

            Notification::make()->title('Import queued')->success()->send();
        } catch (GithubFetchException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    /**
     * Step 4's primary action: generate a catalog token for the team and
     * reveal it inline (once) along with its catalog URL.
     */
    public function generateToken(): void
    {
        $tenant = Filament::getTenant();

        if (! $tenant) {
            Notification::make()->title('No team selected')->danger()->send();

            return;
        }

        $data = $this->tokenForm->getState();

        ['plainToken' => $plainToken] = (new GenerateCatalogToken)
            ->handle($tenant->id, Auth::id(), $data['name']);

        $this->revealedToken = $plainToken;
        $this->revealedCatalogUrl = (new BuildCatalogAccessLink)->handle($plainToken);

        $this->tokenForm->fill();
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
