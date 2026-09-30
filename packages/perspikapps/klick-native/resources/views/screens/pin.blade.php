<x-klick-native::layout :title="__('Choose a PIN')">
    <x-klick-native::heading :title="__('Choose a PIN')" :subtitle="__('It unlocks the app on this phone. Keep it to yourself.')" />

    <x-klick-native::card>
        <form method="POST" action="{{ route('klick-native.pin.store') }}" class="flex flex-col gap-4" data-test="pin-setup">
            @csrf
            <x-klick-native::input name="pin" type="password" :label="__('PIN (6 to 12 digits)')" inputmode="numeric" autocomplete="new-password" pattern="[0-9]*" />
            <x-klick-native::input name="pin_confirmation" type="password" :label="__('Confirm PIN')" inputmode="numeric" autocomplete="new-password" pattern="[0-9]*" />
            <x-klick-native::button>{{ __('Save PIN') }}</x-klick-native::button>
        </form>
    </x-klick-native::card>
</x-klick-native::layout>
