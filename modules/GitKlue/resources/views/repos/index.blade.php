@extends('gitklue::layouts.master', ['title' => 'Repositories'])

@section('content')
    <h1 class="text-2xl font-semibold md:text-3xl">Your repositories</h1>
    <p class="mt-1 text-sm" style="color: var(--gitklue-text-muted);">
        First repository is free. Extra repositories are
        {{ number_format($extraRepoPrice['amount_cents'] / 100, 2) }}
        {{ $extraRepoPrice['currency'] }} each, one-time, on the {{ $tier->label() }} tier.
    </p>

    @unless ($connected)
        <div class="mt-4 rounded-2xl border p-4"
             style="border-color: var(--gitklue-highlight); background-color: var(--gitklue-surface);">
            <p class="text-sm">Connect your GitHub account to read your repositories.</p>
            <a href="{{ route('gitklue.repos.connect') }}"
               class="mt-3 flex min-h-11 w-full items-center justify-center rounded-xl px-4 font-semibold text-white md:w-auto md:px-6"
               style="background-color: var(--gitklue-primary);">
                Connect GitHub
            </a>
        </div>
    @endunless

    <ul class="mt-4 flex flex-col gap-3">
        @forelse ($repos as $repo)
            @php($unlocked = $repo->isUnlockedFor($tier))
            <li class="rounded-2xl border" style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
                @if ($unlocked)
                    <a href="{{ route('gitklue.repos.show', [$repo->owner, $repo->name]) }}"
                       class="flex min-h-11 items-center gap-3 p-4">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $repo->full_name }}</span>
                            <span class="block text-xs" style="color: var(--gitklue-text-muted);">
                                {{ $repo->default_branch ?? 'default branch' }}
                                @if ($repo->is_first_free) &middot; free slot @endif
                                @if ($repo->is_private) &middot; private @endif
                            </span>
                        </span>
                        <span aria-hidden="true" style="color: var(--gitklue-surface-accent);">&rsaquo;</span>
                    </a>
                @else
                    <div class="flex flex-col gap-3 p-4 md:flex-row md:items-center">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold">{{ $repo->full_name }}</span>
                            <span class="block text-xs" style="color: var(--gitklue-text-muted);">
                                Locked &middot; unlock for
                                {{ number_format($extraRepoPrice['amount_cents'] / 100, 2) }}
                                {{ $extraRepoPrice['currency'] }}
                            </span>
                        </span>
                        <button type="button"
                                data-gitklue-checkout="extra_repo"
                                data-gitklue-repo="{{ $repo->getKey() }}"
                                class="flex min-h-11 w-full items-center justify-center rounded-xl px-4 font-semibold text-white md:w-auto"
                                style="background-color: var(--gitklue-highlight);">
                            Unlock
                        </button>
                    </div>
                @endif
            </li>
        @empty
            <li class="rounded-2xl border p-6 text-center text-sm"
                style="border-color: var(--gitklue-border); color: var(--gitklue-text-muted);">
                No repositories connected yet.
            </li>
        @endforelse
    </ul>

    @include('gitklue::partials.checkout')
@endsection
