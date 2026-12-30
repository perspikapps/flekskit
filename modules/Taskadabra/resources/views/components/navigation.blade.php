<nav class="bg-primary-500 p-4 text-white">
    <div class="container mx-auto flex flex-wrap items-center justify-between">
        <!-- Logo -->
        <div class="flex shrink-0 items-center">
            <a href="{{ route('dashboard') }}">
                <x-application-mark class="block h-9 w-auto" />
            </a>

            <em class="ml-2 text-4xl font-bold">Taskadabra!</em>
        </div>

        @if (! request()->is('login') && ! request()->is('register'))
            <!-- Dropdown Menu -->
            <ul class="flex grow justify-center space-x-10">
                <li class="group relative">
                    <button class="group-hover:text-gray-300">Menu 1</button>
                    <ul class="absolute mt-2 hidden space-y-2 group-hover:block">
                        <li><a href="#">Subitem 1.1</a></li>
                        <li><a href="#">Subitem 1.2</a></li>
                        <!-- Add more subitems as needed -->
                    </ul>
                </li>

                <!-- Repeat this block for each menu item -->

                <li class="group relative">
                    <button class="group-hover:text-gray-300">Menu 2</button>
                    <ul class="absolute mt-2 hidden space-y-2 bg-white text-gray-700 group-hover:block">
                        <li><a href="#">Subitem 2.1</a></li>
                        <li><a href="#">Subitem 2.2</a></li>
                        <!-- Add more subitems as needed -->
                    </ul>
                </li>

                <!-- Add more menu items as needed -->
            </ul>
        @endif

        <!-- Login Button -->

        <div class="justify-content-end flex space-x-4">
            @auth
                <x-klick::button size="sm" color="light" href="{{ url('/dashboard') }}" class="text-muted rounded"
                    >My Dashboard
                </x-klick::button>
            @else
                @if (Route::has('login') && ! request()->is('login'))
                    <x-klick::button
                        size="sm"
                        href="{{ route('login') }}"
                        color="primary"
                        class="$content $hover $focus $white-flat $base rounded"
                        >Log in
                    </x-klick::button>
                @endif

                @if (Route::has('register') && ! request()->is('register'))
                    <x-klick::button
                        size="sm"
                        href="{{ route('register') }}"
                        color="primary-outline"
                        class="$content $hover $focus $white-solid $base rounded"
                        content
                        hover
                        white-solid
                        >Register
                    </x-klick::button>
                @endif
            @endauth
        </div>
    </div>
</nav>
