<div class="min-h-screen bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-white">
    <header class="border-b border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <div class="mx-auto flex max-w-screen-xl flex-wrap items-center justify-between gap-2 px-4 py-2">
            <a href="{{ route('welcome') }}" class="inline-flex min-h-11 items-center font-semibold">
                {{ config('app.name') }}
            </a>
            <nav aria-label="Account" class="flex gap-4">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center">My dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center">Log in</a>
                    <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center">Register</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-screen-xl px-4 py-8">
        <h1 class="text-3xl font-bold">Modules</h1>

        <ul class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($modules as $module)
                <li class="flex flex-col rounded-lg bg-white p-6 shadow dark:bg-gray-800">
                    <h2 class="text-xl font-semibold">{{ $module['name'] }}</h2>
                    <p class="mt-2 grow text-gray-600 dark:text-gray-300">{{ $module['description'] }}</p>
                    @if ($module['url'])
                        <a
                            href="{{ $module['url'] }}"
                            aria-label="Open {{ $module['name'] }}"
                            class="mt-4 inline-flex min-h-11 items-center font-semibold text-primary-600 hover:underline dark:text-primary-400"
                        >
                            Open
                        </a>
                    @endif
                </li>
            @empty
                <li>No module is enabled on this site.</li>
            @endforelse
        </ul>
    </main>
</div>
