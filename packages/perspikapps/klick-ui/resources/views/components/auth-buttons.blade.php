{{--
@package perspikapps/klick-ui
@description Auth buttons for navigation (dashboard, login, register)
@used-by SynoPkgHub
--}}

@props([
'class' => ''
])

<div @class([ $class])">
    @auth
    <x-klick::button size="sm" color="light" href="{{ url('/dashboard') }}" @class(['text-muted'])>
        My Dashboard
    </x-klick::button>
    @else
    @if (Route::has('login') && !request()->is('login'))
    <x-klick::button size="sm " href="{{ route('login') }}" color="primary" @class(['login $content $hover $focus
        $white-flat $base' ])>
        Log in
    </x-klick::button>
    @endif
    @if (Route::has('register') && !request()->is('register'))
    <x-klick::button size="sm" href="{{ route('register') }}" color="primary-outline" @class(['register $content $hover
        $focus $white-solid $base'])>
        Register
    </x-klick::button>
    @endif
    @endauth
</div>