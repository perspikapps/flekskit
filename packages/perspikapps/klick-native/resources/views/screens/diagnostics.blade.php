<x-klick-native::layout :title="__('About this phone')">
    <x-klick-native::heading :title="__('About this phone')" />

    <x-klick-native::card>
        <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm">
            <dt class="text-gray-500">{{ __('App version') }}</dt><dd>{{ $device->appVersion }}</dd>
            <dt class="text-gray-500">{{ __('Platform') }}</dt><dd>{{ $device->platform->value }} {{ $device->osVersion }}</dd>
            <dt class="text-gray-500">{{ __('Waiting to send') }}</dt><dd>{{ $outbox['pending'] }}</dd>
            <dt class="text-gray-500">{{ __('Failed') }}</dt><dd>{{ $outbox['dead'] }}</dd>
        </dl>
    </x-klick-native::card>

    <x-klick-native::card>
        <h2 class="font-semibold">{{ __('Capabilities') }}</h2>
        <ul class="flex flex-col gap-2 text-sm" data-test="capabilities">
            @foreach ($capabilities as $status)
                <li class="flex items-start justify-between gap-3">
                    <span>{{ $status->capability }}</span>
                    <span @class(['text-right', 'text-amber-600 dark:text-amber-400' => $status->isDegraded(), 'text-emerald-600 dark:text-emerald-400' => ! $status->isDegraded()])>
                        {{ $status->driver }}@if ($status->isDegraded())<br><span class="text-xs">{{ __($status->degraded) }}</span>@endif
                    </span>
                </li>
            @endforeach
        </ul>
    </x-klick-native::card>

    <form method="POST" action="{{ route('klick-native.sign-out') }}">
        @csrf
        <x-klick-native::button variant="danger">{{ __('Sign out of this phone') }}</x-klick-native::button>
    </form>

    <x-slot:tabs><x-klick-native::tab-bar /></x-slot:tabs>
</x-klick-native::layout>
