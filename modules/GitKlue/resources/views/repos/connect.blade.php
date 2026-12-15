@extends('gitklue::layouts.master', ['title' => 'Connect a repository'])

@section('content')
    <h1 class="text-2xl font-semibold md:text-3xl">Connect a repository</h1>

    @if ($error)
        <p class="mt-4 rounded-xl border px-4 py-3 text-sm"
           style="border-color: var(--gitklue-danger); color: var(--gitklue-danger);">
            {{ $error }}
        </p>
    @endif

    <form method="GET" class="mt-4 flex flex-col gap-2 md:flex-row">
        <label for="gitklue-search" class="sr-only">Search your GitHub repositories</label>
        <input id="gitklue-search" name="q" value="{{ $search }}" type="search"
               placeholder="owner/name"
               class="min-h-11 flex-1 rounded-xl border px-4"
               style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface); color: var(--gitklue-text);">
        <button type="submit"
                class="min-h-11 rounded-xl px-5 font-semibold text-white"
                style="background-color: var(--gitklue-primary);">
            Search
        </button>
    </form>

    <ul class="mt-4 flex flex-col gap-3">
        @forelse ($available as $repository)
            @php($alreadyConnected = in_array($repository['full_name'], $connectedFullNames, true))
            <li class="rounded-2xl border p-4"
                style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
                <div class="flex flex-col gap-3 md:flex-row md:items-center">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $repository['full_name'] }}</p>
                        <p class="truncate text-xs" style="color: var(--gitklue-text-muted);">
                            {{ $repository['description'] ?: 'No description' }}
                        </p>
                    </div>

                    @if ($alreadyConnected)
                        <span class="flex min-h-11 items-center justify-center text-sm"
                              style="color: var(--gitklue-text-muted);">Connected</span>
                    @else
                        <form method="POST" action="{{ route('gitklue.repos.store') }}" class="md:w-auto">
                            @csrf
                            <input type="hidden" name="owner" value="{{ $repository['owner'] }}">
                            <input type="hidden" name="name" value="{{ $repository['name'] }}">
                            <input type="hidden" name="github_id" value="{{ $repository['id'] }}">
                            <input type="hidden" name="default_branch" value="{{ $repository['default_branch'] }}">
                            <input type="hidden" name="private" value="{{ $repository['private'] ? 1 : 0 }}">
                            <button type="submit"
                                    class="flex min-h-11 w-full items-center justify-center rounded-xl px-5 font-semibold text-white md:w-auto"
                                    style="background-color: var(--gitklue-primary);">
                                Connect
                            </button>
                        </form>
                    @endif
                </div>
            </li>
        @empty
            <li class="rounded-2xl border p-6 text-center text-sm"
                style="border-color: var(--gitklue-border); color: var(--gitklue-text-muted);">
                Nothing to show.
            </li>
        @endforelse
    </ul>
@endsection
