<header class="sticky top-0 z-50 w-full bg-white/90 shadow-sm backdrop-blur">
    <nav class="container mx-auto flex items-center justify-between px-4 py-2">
        <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2 font-semibold text-gray-900">
            <x-synopkghub::icons.package-git class="h-8 w-8" />
            <span>{{ config('app.name') }}</span>
        </a>

        <div class="flex items-center gap-2">
            @auth
                <a href="{{ url('/app') }}"
                    class="inline-flex min-h-11 items-center rounded-lg px-4 py-2 font-medium text-gray-700 hover:bg-gray-100">Dashboard</a>
            @else
                <a href="{{ route('login') }}"
                    class="inline-flex min-h-11 items-center rounded-lg px-4 py-2 font-medium text-gray-700 hover:bg-gray-100">Log in</a>
                <a href="{{ route('register') }}"
                    class="inline-flex min-h-11 items-center rounded-lg bg-primary-500 px-4 py-2 font-medium text-white hover:bg-primary-600">Register</a>
            @endauth
        </div>
    </nav>
</header>
