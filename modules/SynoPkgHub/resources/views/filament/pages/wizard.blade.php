<x-filament-panels::page>
    <div class="space-y-6">
        <nav aria-label="SynoPkgHub wizard" class="-mx-1 overflow-x-auto px-1 pb-2">
            <ol class="flex min-w-max items-center gap-2 sm:min-w-0 sm:justify-between">
                @foreach ($this->getSteps() as $number => $step)
                    @php
                        $isCurrent = $number === $this->getCurrentStep();
                        $isComplete = $this->isStepComplete($number);
                    @endphp

                    <li class="flex flex-1 items-center gap-2">
                        <button
                            type="button"
                            wire:click="goToStep({{ $number }})"
                            title="{{ $step['description'] }}"
                            @class([
                                'flex min-h-11 items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                                'bg-primary-600 text-white' => $isCurrent,
                                'bg-primary-50 text-primary-700 hover:bg-primary-100 dark:bg-primary-500/10 dark:text-primary-400' => ! $isCurrent && $isComplete,
                                'bg-gray-50 text-gray-600 hover:bg-gray-100 dark:bg-white/5 dark:text-gray-400' => ! $isCurrent && ! $isComplete,
                            ])
                            @if ($isCurrent) aria-current="step" @endif
                        >
                            <span
                                @class([
                                    'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold',
                                    'bg-white/20 text-white' => $isCurrent,
                                    'bg-primary-600 text-white' => ! $isCurrent && $isComplete,
                                    'bg-gray-200 text-gray-600 dark:bg-white/10 dark:text-gray-400' => ! $isCurrent && ! $isComplete,
                                ])
                            >
                                @if ($isComplete && ! $isCurrent)
                                    @svg('heroicon-o-check', 'h-3.5 w-3.5')
                                @else
                                    {{ $number }}
                                @endif
                            </span>

                            <span>{{ $step['label'] }}</span>
                        </button>

                        @unless ($loop->last)
                            <span class="hidden h-px flex-1 bg-gray-200 sm:block dark:bg-white/10"></span>
                        @endunless
                    </li>
                @endforeach
            </ol>
        </nav>

        <div
            class="rounded-xl border border-gray-200 bg-white p-4 dark:border-white/10 dark:bg-white/5 sm:p-6"
            @if (
                ($this->getCurrentStep() === 1 && ! $this->isStepComplete(1))
                || ($this->getCurrentStep() === 2 && $this->getSelectedRepository() && ! $this->isStepComplete(2))
            ) wire:poll.5s @endif
        >
            <div class="mb-4">
                <h2 class="text-base font-semibold text-gray-950 dark:text-white">
                    Step {{ $this->getCurrentStep() }}: {{ $this->getSteps()[$this->getCurrentStep()]['label'] }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ $this->getSteps()[$this->getCurrentStep()]['description'] }}
                </p>
            </div>

            <div class="space-y-4">
                @if ($this->getCurrentStep() === 1)
                    @if ($this->getVisibleGithubApps()->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($this->getVisibleGithubApps() as $app)
                                <a
                                    href="{{ $this->getConnectUrl($app) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="fi-btn fi-btn-size-md fi-btn-color-primary fi-btn-outlined inline-flex min-h-11 items-center gap-1.5 font-semibold"
                                >
                                    <x-filament::icon icon="heroicon-o-link" class="h-5 w-5" />
                                    Connect {{ $app->name }}
                                </a>
                            @endforeach
                        </div>

                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if ($this->getConnectedRepositoriesCount() > 0)
                                {{ $this->getConnectedRepositoriesCount() }} repositor{{ $this->getConnectedRepositoriesCount() === 1 ? 'y is' : 'ies are' }} available to import from.
                            @else
                                No repositories available yet — connect a GitHub App above, then authorise it for the repositories you want to track.
                            @endif
                        </p>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            No GitHub App is available to this team yet. Ask an administrator to grant visibility for one.
                        </p>
                    @endif
                @elseif ($this->getCurrentStep() === 2)
                    @if ($this->getExistingRepositories()->isNotEmpty())
                        <div class="space-y-2">
                            @foreach ($this->getExistingRepositories() as $repository)
                                <button
                                    type="button"
                                    wire:key="repository-{{ $repository->id }}"
                                    wire:click="selectRepository({{ $repository->id }})"
                                    @class([
                                        'flex min-h-11 w-full items-center justify-between gap-3 rounded-lg border px-3 py-2 text-left text-sm transition-colors',
                                        'border-primary-600 bg-primary-50 text-primary-700 dark:border-primary-400 dark:bg-primary-500/10 dark:text-primary-400' => $repository->id === $this->repositoryId,
                                        'border-gray-200 text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5' => $repository->id !== $this->repositoryId,
                                    ])
                                >
                                    <span class="truncate">{{ $repository->name ?: $repository->url }}</span>
                                    @if ($repository->id === $this->repositoryId)
                                        @svg('heroicon-o-check', 'h-4 w-4 shrink-0')
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if ($this->getConnectedRepositoriesCount() > 0)
                        <form wire:submit="registerRepository" class="space-y-4">
                            {{ $this->repositoryForm }}

                            <x-filament::button type="submit">
                                Connect Repository
                            </x-filament::button>
                        </form>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            No repository is available yet — go back to step 1 and connect a GitHub App first.
                        </p>

                        <x-filament::button type="button" color="gray" wire:click="goToStep(1)">
                            Back to Connect GitHub
                        </x-filament::button>
                    @endif

                    @php $repository = $this->getSelectedRepository(); @endphp

                    @if ($repository)
                        @php $latestLog = $this->getLatestImportLog(); @endphp

                        <div class="space-y-2 border-t border-gray-200 pt-4 dark:border-white/10">
                            <p class="text-sm text-gray-700 dark:text-gray-300">
                                {{ $repository->name ?: $repository->url }}
                            </p>

                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                @if ($this->isStepComplete(2))
                                    Imported successfully
                                    @if ($latestLog?->created_at)
                                        ({{ $latestLog->created_at->diffForHumans() }})
                                    @endif
                                @elseif ($latestLog)
                                    Last attempt failed: {{ $latestLog->error_message }}
                                @else
                                    No import has been triggered for this repository yet.
                                @endif
                            </p>

                            <x-filament::button type="button" color="gray" wire:click="triggerImport">
                                Import now
                            </x-filament::button>
                        </div>
                    @endif
                @elseif ($this->getCurrentStep() === 3)
                    @foreach ($this->getCurrentStepWidgets() as $widget => $params)
                        @livewire($widget, $params)
                    @endforeach
                @elseif ($this->getCurrentStep() === 4)
                    <form wire:submit="generateToken" class="space-y-4">
                        {{ $this->tokenForm }}

                        <x-filament::button type="submit">
                            Generate Token
                        </x-filament::button>
                    </form>

                    @if ($revealedToken)
                        <div
                            x-data="{ copied: false }"
                            class="space-y-3 rounded-lg border border-primary-200 bg-primary-50 p-4 text-sm dark:border-primary-500/20 dark:bg-primary-500/10"
                        >
                            <p class="font-medium text-primary-800 dark:text-primary-300">
                                This token will only be shown once — copy it now.
                            </p>

                            <div class="space-y-1">
                                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">Token</p>
                                <code class="block truncate rounded bg-white px-2 py-1 text-xs dark:bg-gray-900">{{ $revealedToken }}</code>
                            </div>

                            <div class="space-y-1">
                                <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">Catalog URL</p>
                                <code class="block truncate rounded bg-white px-2 py-1 text-xs dark:bg-gray-900">{{ $revealedCatalogUrl }}</code>
                            </div>

                            <x-filament::button
                                type="button"
                                color="gray"
                                x-on:click="
                                    navigator.clipboard.writeText(@js($revealedCatalogUrl));
                                    copied = true;
                                    setTimeout(() => copied = false, 2000);
                                "
                            >
                                <span x-show="! copied">Copy catalog URL</span>
                                <span x-show="copied" x-cloak>Copied!</span>
                            </x-filament::button>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if ($this->isStepComplete(4))
                                You have generated {{ $this->getTokenCount() }} catalog token{{ $this->getTokenCount() === 1 ? '' : 's' }}.
                            @else
                                No catalog tokens generated yet.
                            @endif
                        </p>
                    @endif
                @endif
            </div>
        </div>

        <div class="flex items-center justify-between gap-3">
            <x-filament::button
                type="button"
                color="gray"
                wire:click="goToPreviousStep"
                :disabled="$this->getCurrentStep() === 1"
            >
                Previous
            </x-filament::button>

            @if ($this->getCurrentStep() < 4)
                <x-filament::button
                    type="button"
                    wire:click="goToNextStep"
                    :disabled="! $this->isStepComplete($this->getCurrentStep())"
                >
                    Next
                </x-filament::button>
            @endif
        </div>
    </div>
</x-filament-panels::page>
