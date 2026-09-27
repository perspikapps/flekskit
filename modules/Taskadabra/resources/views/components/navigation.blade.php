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
                <a href="{{ url('/dashboard') }}" class="inline-flex min-h-11 items-center justify-center rounded px-4 py-2 font-medium transition text-gray-600 hover:bg-gray-100">My Dashboard</a>
            @else
                @if (Route::has('login') && !request()->is('login'))
                    <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center justify-center rounded px-4 py-2 font-medium transition bg-primary-500 text-white hover:bg-primary-600">Log in</a>
                @endif

                @if (Route::has('register') && !request()->is('register'))
                    <a href="{{ route('register') }}" class="inline-flex min-h-11 items-center justify-center rounded px-4 py-2 font-medium transition border border-primary-500 text-primary-500 hover:bg-primary-50">Register</a>
                @endif
            @endauth

        </div>

    </div>

</nav>
