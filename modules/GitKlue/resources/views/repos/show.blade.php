@extends('gitklue::layouts.master', ['title' => ($repo?->full_name ?? 'Repository')])

@section('content')
    <div class="flex flex-wrap items-center gap-2">
        <h1 class="min-w-0 flex-1 truncate text-xl font-semibold md:text-2xl">
            {{ $repo?->full_name ?? 'Repository' }}
        </h1>
        @if ($repo)
            <a href="{{ $repo->github_url }}" target="_blank" rel="noopener"
               class="flex min-h-11 items-center rounded-xl border px-3 text-sm"
               style="border-color: var(--gitklue-border);">
                Open on GitHub
            </a>
        @endif
    </div>

    <form method="GET" class="mt-4 flex flex-col gap-2">
        <div class="flex flex-col gap-2 md:flex-row">
            <label for="gitklue-branch" class="sr-only">Branch</label>
            <select id="gitklue-branch" name="branch"
                    class="min-h-11 flex-1 rounded-xl border px-3"
                    style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">
                <option value="">{{ $repo?->default_branch ?? 'Default branch' }}</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch['name'] }}" @selected($filters['branch'] === $branch['name'])>
                        {{ $branch['name'] }}
                    </option>
                @endforeach
            </select>

            <div class="relative flex-1">
                <label for="gitklue-branch-filter" class="sr-only">Filter branches by name</label>
                <input id="gitklue-branch-filter" name="branch_filter" value="{{ $branchFilter }}"
                       type="search" placeholder="Filter branches"
                       @disabled(! $tier->canFilter())
                       class="min-h-11 w-full rounded-xl border px-3 disabled:opacity-60"
                       style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">
                @unless ($tier->canFilter())
                    <span class="absolute top-1/2 right-3 -translate-y-1/2 text-xs font-semibold"
                          style="color: var(--gitklue-highlight);"
                          title="Hobby tier unlocks branch filtering">&#128274; Hobby</span>
                @endunless
            </div>
        </div>

        <div class="flex flex-col gap-2 md:flex-row">
            <label for="gitklue-author" class="sr-only">Filter commits by author</label>
            <input id="gitklue-author" name="author" value="{{ $filters['author'] }}"
                   type="text" placeholder="Author"
                   @disabled(! $tier->canFilter())
                   class="min-h-11 flex-1 rounded-xl border px-3 disabled:opacity-60"
                   style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">

            <label for="gitklue-since" class="sr-only">From date</label>
            <input id="gitklue-since" name="since" value="{{ $filters['since'] }}"
                   type="date" @disabled(! $tier->canFilter())
                   class="min-h-11 flex-1 rounded-xl border px-3 disabled:opacity-60"
                   style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">

            <label for="gitklue-until" class="sr-only">To date</label>
            <input id="gitklue-until" name="until" value="{{ $filters['until'] }}"
                   type="date" @disabled(! $tier->canFilter())
                   class="min-h-11 flex-1 rounded-xl border px-3 disabled:opacity-60"
                   style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">

            <button type="submit"
                    class="min-h-11 rounded-xl px-5 font-semibold text-white"
                    style="background-color: var(--gitklue-primary);">
                Apply
            </button>
        </div>

        @unless ($tier->canFilter())
            <p class="text-xs" style="color: var(--gitklue-text-muted);">
                Branch and commit filtering are part of
                <a href="{{ route('gitklue.pricing') }}" class="underline"
                   style="color: var(--gitklue-highlight);">Hobby</a>.
            </p>
        @endunless
    </form>

    @if ($workflows->isNotEmpty())
        <section class="mt-4 rounded-2xl border p-4"
                 style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
            <h2 class="text-sm font-semibold">Workflows</h2>
            <div class="mt-3 flex flex-col gap-2">
                @foreach ($workflows as $workflow)
                    <form method="POST"
                          action="{{ route('gitklue.workflows.dispatch', [$owner, $name, $workflow['id']]) }}"
                          class="flex flex-col gap-2 md:flex-row md:items-center">
                        @csrf
                        <span class="min-w-0 flex-1 truncate text-sm">{{ $workflow['name'] }}</span>

                        <label for="gitklue-ref-{{ $workflow['id'] }}" class="sr-only">Branch to run on</label>
                        <select id="gitklue-ref-{{ $workflow['id'] }}" name="ref"
                                class="min-h-11 rounded-xl border px-3"
                                style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">
                            @foreach ($branches as $branch)
                                <option value="{{ $branch['name'] }}">{{ $branch['name'] }}</option>
                            @endforeach
                        </select>

                        <button type="submit"
                                class="min-h-11 rounded-xl px-4 font-semibold text-white"
                                style="background-color: var(--gitklue-highlight);">
                            Run
                        </button>
                    </form>
                @endforeach
            </div>
        </section>
    @endif

    <div class="mt-4">
        @include('gitklue::partials.graph', [
            'graph' => $graph,
            'owner' => $owner,
            'name' => $name,
        ])
    </div>
@endsection
