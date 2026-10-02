@props(['title' => null])
{{-- Mobile-first app shell of the kit's screens (WebView + desktop emulation). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <title>{{ $title ?? config('app.name') }}</title>
    @vite(['resources/css/app.css'])
    @stack('klick-native.head')
</head>
<body class="flex min-h-full flex-col bg-gray-50 text-gray-900 dark:bg-gray-950 dark:text-gray-100">
    <main class="mx-auto flex w-full max-w-md flex-1 flex-col gap-6 px-4 pt-[max(1.5rem,env(safe-area-inset-top))] pb-[max(1.5rem,env(safe-area-inset-bottom))]">
        @if (session('klick-native.status'))
            <p role="status" class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">
                {{ session('klick-native.status') }}
            </p>
        @endif

        {{ $slot }}
    </main>

    @isset($tabs)
        {{ $tabs }}
    @endisset

    @include('klick-native::partials.bridge')
    @stack('klick-native.scripts')
</body>
</html>
