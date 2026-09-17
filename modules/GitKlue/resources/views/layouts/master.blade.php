<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'GitKlue' }} - {{ config('app.name', 'FleksKit') }}</title>
    <meta name="description" content="{{ $description ?? 'Read your GitHub history as a graph, from your phone.' }}">

    @vite(['modules/GitKlue/resources/assets/css/app.css', 'modules/GitKlue/resources/assets/js/app.js'])
    @stack('head')
</head>

<body class="gitklue min-h-dvh">
    <header class="sticky top-0 z-20 border-b"
            style="background-color: var(--gitklue-primary); border-color: var(--gitklue-border);">
        <div class="mx-auto flex max-w-5xl items-center gap-2 px-4 py-2 md:px-6">
            <a href="{{ route('gitklue.repos.index') }}"
               class="flex min-h-11 min-w-11 items-center gap-2 rounded-lg px-2 text-lg font-semibold text-white"
               aria-label="GitKlue home">
                <span aria-hidden="true"
                      class="inline-block h-3 w-3 rounded-full"
                      style="background-color: var(--gitklue-highlight);"></span>
                GitKlue
            </a>

            <nav class="ml-auto flex items-center gap-1">
                <a href="{{ route('gitklue.pricing') }}"
                   class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-white/90 hover:text-white">
                    Pricing
                </a>
                @auth
                    <a href="{{ route('gitklue.repos.connect') }}"
                       class="flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold"
                       style="background-color: var(--gitklue-surface-accent); color: #08222f;">
                        Add repo
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('status') || session('locked') || ($notice ?? null))
        <div class="mx-auto max-w-5xl px-4 pt-4 md:px-6">
            @if (session('status'))
                <p class="rounded-xl border px-4 py-3 text-sm"
                   style="border-color: var(--gitklue-surface-accent); color: var(--gitklue-text);">
                    {{ session('status') }}
                </p>
            @endif

            @foreach (array_filter([session('locked'), $notice ?? null]) as $message)
                <p class="mt-2 rounded-xl border px-4 py-3 text-sm"
                   style="border-color: var(--gitklue-danger); color: var(--gitklue-danger);">
                    {{ $message }}
                </p>
            @endforeach
        </div>
    @endif

    <main class="mx-auto max-w-5xl px-4 py-4 pb-16 md:px-6 md:py-8">
        {{ $slot ?? '' }}
        @yield('content')
    </main>
</body>

</html>
