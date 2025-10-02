<footer class="sticky bottom-0 z-40 w-full p-4 text-white bg-gray-900">

    <div class="container mx-auto">
        <div class="flex flex-col items-start justify-between space-y-4 lg:flex-row lg:items-center lg:space-y-0">

            <!-- Language Dropdown -->
            <x-klick::languages
                class="flex-none bg-gray-900 border-gray-500 hover:bg-gray-50 hover:text-gray-700 focus:bg-gray-50 active:bg-gray-50" />

            <!-- Logo & 2 lines text -->
            <x-klick::alaudida.badge />

            <!-- Links -->
            <div class="flex flex-row items-center justify-center space-x-4">
                <a href="{{ route('synopkghub.pages', ['page' => 'terms']) }}" class="text-white">Terms</a>
                <a href="{{ route('synopkghub.pages', ['page' => 'privacy']) }}" class="text-white">Privacy</a>
                <a href="{{ route('synopkghub.pages', ['page' => 'security']) }}" class="text-white">Security</a>
                <a href="{{ route('synopkghub.pages', ['page' => 'status']) }}" class="text-white">Status</a>
                <a href="{{ route('synopkghub.pages', ['page' => 'cookies-settings']) }}" class="text-white">Cookies Settings</a>
            </div>

            <!-- Social Network Links -->
            <div class="flex flex-row space-x-4">
                <a href="#" class="text-white">
                    <x-fab-facebook class="h-7 w-7" />
                </a>
                <a href="#" class="text-white">
                    <x-fab-twitter class="h-7 w-7" />
                </a>
                <a href="#" class="text-white">
                    <x-fab-instagram class="h-7 w-7" />
                </a>
                <a href="#" class="text-white">
                    <x-fab-youtube class="h-7 w-7" />
                </a>
                <a href="#" class="text-white">
                    <x-fab-linkedin class="h-7 w-7" />
                </a>
            </div>
        </div>
    </div>
</footer>