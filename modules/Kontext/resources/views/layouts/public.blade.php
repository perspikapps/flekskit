<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}Kontext MCP Hosting</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-full bg-gray-50 text-gray-900 antialiased dark:bg-gray-950 dark:text-gray-100">
    <header class="border-b border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3">
            <a href="{{ route('kontext.catalog.index') }}" class="inline-flex min-h-11 items-center gap-2 text-lg font-semibold">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-indigo-600 text-white">K</span>
                Kontext
            </a>
            @auth
                <a href="{{ url('/app') }}" class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-medium text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-gray-800">Dashboard</a>
            @else
                <a href="{{ url('/app/login') }}" class="inline-flex min-h-11 items-center rounded-lg px-4 text-sm font-medium text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-gray-800">Sign in</a>
            @endauth
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-6 sm:py-10">
        @yield('content')
    </main>

    <script>
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-copy-target]');
            if (! button) return;
            const target = document.getElementById(button.dataset.copyTarget);
            navigator.clipboard.writeText(target.innerText).then(() => {
                const label = button.textContent;
                button.textContent = 'Copied';
                setTimeout(() => (button.textContent = label), 1500);
            });
        });
    </script>
</body>
</html>
