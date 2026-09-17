@extends('gitklue::layouts.master', ['title' => 'Pricing'])

@section('content')
    <h1 class="text-2xl font-semibold md:text-3xl">Pricing</h1>
    <p class="mt-1 text-sm" style="color: var(--gitklue-text-muted);">
        Your first repository is free. Everything else is a one-time payment - no subscriptions.
    </p>

    <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
        <section class="flex flex-col rounded-2xl border p-5"
                 style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
            <h2 class="text-lg font-semibold">Free</h2>
            <p class="mt-1 text-3xl font-bold" style="color: var(--gitklue-primary);">&euro;0</p>
            <ul class="mt-4 flex-1 space-y-2 text-sm" style="color: var(--gitklue-text-muted);">
                <li>1 repository</li>
                <li>Commit graph</li>
                <li>Commit detail, comments and files</li>
            </ul>
            <p class="mt-4 text-xs" style="color: var(--gitklue-text-muted);">Included with your account.</p>
        </section>

        <section class="flex flex-col rounded-2xl border p-5"
                 style="border-color: var(--gitklue-surface-accent); background-color: var(--gitklue-surface);">
            <h2 class="text-lg font-semibold">Extra repository</h2>
            <p class="mt-1 text-3xl font-bold" style="color: var(--gitklue-surface-accent);">
                &euro;{{ number_format($extraRepoPrice['amount_cents'] / 100, 2) }}
            </p>
            <ul class="mt-4 flex-1 space-y-2 text-sm" style="color: var(--gitklue-text-muted);">
                <li>One more repository, for life</li>
                <li>Half price on Hobby and above</li>
                <li>Not needed on Pro - it is unlimited</li>
            </ul>
            <a href="{{ route('gitklue.repos.index') }}"
               class="mt-4 flex min-h-11 items-center justify-center rounded-xl font-semibold text-white"
               style="background-color: var(--gitklue-primary);">
                Choose a repository
            </a>
        </section>

        <section class="flex flex-col rounded-2xl border p-5"
                 style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
            <h2 class="text-lg font-semibold">Hobby</h2>
            <p class="mt-1 text-3xl font-bold" style="color: var(--gitklue-primary);">
                &euro;{{ number_format(($tierPrices['hobby'] ?? 0) / 100, 2) }}
            </p>
            <ul class="mt-4 flex-1 space-y-2 text-sm" style="color: var(--gitklue-text-muted);">
                <li>Filter branches by name</li>
                <li>Filter commits by author and date</li>
                <li>Extra repositories at &euro;1</li>
            </ul>
            @if ($signedIn && ! $tier->atLeast(\Modules\GitKlue\Enums\Tier::Hobby))
                <button type="button" data-gitklue-checkout="hobby"
                        class="mt-4 flex min-h-11 items-center justify-center rounded-xl font-semibold text-white"
                        style="background-color: var(--gitklue-primary);">
                    Buy Hobby
                </button>
            @else
                <p class="mt-4 text-center text-xs" style="color: var(--gitklue-text-muted);">
                    {{ $signedIn ? 'Already included in your tier.' : 'Sign in to buy.' }}
                </p>
            @endif
        </section>

        <section class="flex flex-col rounded-2xl border p-5"
                 style="border-color: var(--gitklue-highlight); background-color: var(--gitklue-surface);">
            <h2 class="text-lg font-semibold">Pro</h2>
            <p class="mt-1 text-3xl font-bold" style="color: var(--gitklue-highlight);">
                &euro;{{ number_format(($tierPrices['pro'] ?? 0) / 100, 2) }}
            </p>
            <ul class="mt-4 flex-1 space-y-2 text-sm" style="color: var(--gitklue-text-muted);">
                <li>Everything in Hobby</li>
                <li>Trigger GitHub Actions workflows</li>
                <li>Unlimited repositories</li>
            </ul>
            @if ($signedIn && $tier !== \Modules\GitKlue\Enums\Tier::Pro)
                <button type="button" data-gitklue-checkout="pro"
                        class="mt-4 flex min-h-11 items-center justify-center rounded-xl font-semibold text-white"
                        style="background-color: var(--gitklue-highlight);">
                    {{ $tier === \Modules\GitKlue\Enums\Tier::Hobby
                        ? 'Upgrade for €' . number_format(($tierPrices['hobby_to_pro'] ?? 0) / 100, 2)
                        : 'Buy Pro' }}
                </button>
            @else
                <p class="mt-4 text-center text-xs" style="color: var(--gitklue-text-muted);">
                    {{ $signedIn ? 'You are on Pro.' : 'Sign in to buy.' }}
                </p>
            @endif
        </section>
    </div>

    @auth
        @include('gitklue::partials.checkout')
    @endauth
@endsection
