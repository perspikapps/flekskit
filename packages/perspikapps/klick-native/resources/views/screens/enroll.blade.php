<x-klick-native::layout :title="__('Connect this phone')">
    <x-klick-native::heading :title="__('Connect this phone')" :subtitle="__('Scan the code your manager gave you, or sign in with your account.')" />

    @if ($step['step'] === 'credentials')
        <x-klick-native::card>
            <h2 class="text-lg font-semibold">{{ __('I have a code') }}</h2>
            <form method="POST" action="{{ route('klick-native.enroll.code') }}" class="flex flex-col gap-4" data-test="enroll-code">
                @csrf
                <x-klick-native::input name="code" :label="__('Pairing code')" :value="$code" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" placeholder="ABCDE-FGHJK" />
                <x-klick-native::button>{{ __('Connect') }}</x-klick-native::button>
            </form>
        </x-klick-native::card>

        <div class="flex items-center gap-3 text-sm text-gray-500"><span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span>{{ __('or') }}<span class="h-px flex-1 bg-gray-200 dark:bg-gray-800"></span></div>

        <x-klick-native::card>
            <h2 class="text-lg font-semibold">{{ __('Sign in with my account') }}</h2>
            <form method="POST" action="{{ route('klick-native.enroll.sign-in') }}" class="flex flex-col gap-4" data-test="enroll-sign-in">
                @csrf
                <x-klick-native::input name="email" type="email" :label="__('Email')" autocomplete="username" inputmode="email" />
                <x-klick-native::input name="password" type="password" :label="__('Password')" autocomplete="current-password" />
                <x-klick-native::button variant="secondary">{{ __('Sign in') }}</x-klick-native::button>
            </form>
        </x-klick-native::card>
    @elseif ($step['step'] === 'two_factor')
        <x-klick-native::card>
            <h2 class="text-lg font-semibold">{{ __('Two-factor authentication') }}</h2>
            <form method="POST" action="{{ route('klick-native.enroll.sign-in') }}" class="flex flex-col gap-4" data-test="enroll-two-factor">
                @csrf
                <x-klick-native::input name="code" :label="__('Authentication code')" inputmode="numeric" autocomplete="one-time-code" />
                <x-klick-native::input name="recovery_code" :label="__('Or a recovery code')" autocomplete="off" />
                <x-klick-native::button>{{ __('Continue') }}</x-klick-native::button>
            </form>
        </x-klick-native::card>
    @elseif ($step['step'] === 'team')
        <x-klick-native::card>
            <h2 class="text-lg font-semibold">{{ __('Choose your team') }}</h2>
            <form method="POST" action="{{ route('klick-native.enroll.sign-in') }}" class="flex flex-col gap-3" data-test="enroll-team">
                @csrf
                @foreach ($step['teams'] as $team)
                    <x-klick-native::button variant="secondary" name="team_id" value="{{ $team['id'] }}">{{ $team['name'] }}</x-klick-native::button>
                @endforeach
            </form>
        </x-klick-native::card>
    @endif

    @if ($step['step'] !== 'credentials')
        <form method="POST" action="{{ route('klick-native.enroll.restart') }}">
            @csrf
            <x-klick-native::button variant="secondary">{{ __('Start again') }}</x-klick-native::button>
        </form>
    @endif
</x-klick-native::layout>
