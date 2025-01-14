<nav class="p-4 text-white bg-primary-500">
    <div class="container flex items-center justify-between mx-auto">

        <!-- Logo -->
        <div class="flex items-center shrink-0">
            <a href="{{ route('dashboard') }}">
                <x-application-mark class="block w-auto h-9" />
            </a>

            <em class="ml-2 text-4xl font-bold">Taskadabra!</em>
        </div>

        @if (!request()->is('login') && !request()->is('register'))
            <!-- Dropdown Menu -->
            <ul class="flex justify-center space-x-10 grow">
                <li class="relative group">
                    <button class="group-hover:text-gray-300">Menu 1</button>
                    <ul class="absolute hidden mt-2 space-y-2 group-hover:block">
                        <li><a href="#">Subitem 1.1</a></li>
                        <li><a href="#">Subitem 1.2</a></li>
                        <!-- Add more subitems as needed -->
                    </ul>
                </li>

                <!-- Repeat this block for each menu item -->

                <li class="relative group">
                    <button class="group-hover:text-gray-300">Menu 2</button>
                    <ul class="absolute hidden mt-2 space-y-2 text-gray-700 bg-white group-hover:block">
                        <li><a href="#">Subitem 2.1</a></li>
                        <li><a href="#">Subitem 2.2</a></li>
                        <!-- Add more subitems as needed -->
                    </ul>
                </li>

                <!-- Add more menu items as needed -->
            </ul>
        @endif

        <!-- Login Button -->

        <div class="flex space-x-4 justify-content-end">

            @auth
                <x-klick::button size="sm" color='light' href="{{ url('/dashboard') }}" class="rounded text-muted">My
                    Dashboard
                </x-klick::button>
            @else
                @if (Route::has('login') && !request()->is('login'))
                    <x-klick::button size="sm" href="{{ route('login') }}" color="primary"
                        class="$content $hover $focus $white-flat $base rounded">Log in
                    </x-klick::button>
                @endif

                @if (Route::has('register') && !request()->is('register'))
                    <x-klick::button size="sm" href="{{ route('register') }}" color="primary-outline"
                        class="$content $hover $focus $white-solid $base rounded" content hover white-solid>Register
                    </x-klick::button>
                @endif
            @endauth

        </div>

    </div>

</nav>
