{{--
@package perspikapps/klick-ui
@description Auth buttons for navigation (dashboard, login, register)
@used-by SynoPkgHub
--}}

@props([
'class' => '',
'fullWidth' => false,
])

<div @class([ $class])">
    @auth
    <x-klick::button size="sm" color="light" href="{{ url('/dashboard') }}"
        class="rounded text-muted {{ $fullWidth ? 'w-full' : '' }}">My Dashboard</x-klick::button>
    @else
    @if (Route::has('login') && !request()->is('login'))
    <x-klick::button size="sm" href="{{ route('login') }}" color="primary"
        class="$content $hover $focus $white-flat $base rounded border-2 md:border-0 {{ $fullWidth ? 'w-full' : '' }}">
        Log in</x-klick::button>
    @endif
    @if (Route::has('register') && !request()->is('register'))
    <x-klick::button size="sm" href="{{ route('register') }}" color="primary-outline"
        class="$content $hover $focus $white-solid $base rounded {{ $fullWidth ? 'w-full' : '' }}">Register
    </x-klick::button>
    @endif
    @endauth
</div>