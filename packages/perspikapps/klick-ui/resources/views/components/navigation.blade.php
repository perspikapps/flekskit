@props([
'class' => '',
'menu' => []
])

{{--
@used-by SynoPkgHub
@description Responsive navigation bar for modular applications.
--}}

<nav x-data="{ open: false }" {{ $attributes->merge(['class' => 'text-white bg-primary-500 ' . $class]) }}>
    <div class="max-w-screen-xl flex items-center justify-between mx-auto px-4">
        <!-- Left: Logo -->
        <a href="{{ route('welcome') }}" class="py-4 flex items-center space-x-3 rtl:space-x-reverse flex-shrink-0">
            <!-- Git Package SVG Logo -->
            <x-synopkghub::icons.package-git class="w-10 h-10 text-white" />
        </a>
        <!-- Center: Desktop Menu -->
        @if (!request()->is('login') && !request()->is('register'))
        <div class="hidden md:flex flex-1 justify-center mx-4" id="navbar-dropdown">
            <x-klick::menu :items="$menu" class="" buttonClass="py-4" />
        </div>
        @endif
        <!-- Right: Auth Buttons & Hamburger -->
        <div class="flex items-center space-x-2">
            <!-- Desktop Auth Buttons -->
            <x-klick::auth-buttons class="hidden md:flex space-x-4" />

            <!-- Mobile Only Register Button -->
            <div class="flex md:hidden">
                @if (Route::has('register') && !request()->is('register'))
                <x-klick::button size="sm" href="{{ route('register') }}" color="primary-outline"
                    class="$content $hover $focus $white-solid $base rounded">Register</x-klick::button>
                @endif
            </div>

            <!-- Hamburger Menu Button for Mobile -->
            <x-klick::hamburger x-bind:open="open" class="text-gray-200 md:hidden dark:text-gray-400 "
                aria-controls="navbar-dropdown" />
        </div>
    </div>
    <!-- Mobile Dropdown Menu -->
    <div x-show="open" x-transition class="md:hidden bg-primary-600 border-t border-primary-700">
        <div class="px-4 pt-4 pb-2 space-y-2">
            @if (!request()->is('login') && !request()->is('register'))
            <x-klick::menu :items="$menu" orientation="vertical" />
            @endif

            <x-klick::auth-buttons fullWidth="true" class="flex flex-col gap-2 mt-4" />

        </div>
    </div>
</nav>