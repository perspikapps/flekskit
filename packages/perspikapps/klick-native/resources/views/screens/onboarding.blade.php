<x-klick-native::layout :title="__($step->title)">
    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __(':surface · step :position of :total', ['surface' => __($surface->label()), 'position' => $position, 'total' => $total]) }}</p>
    <x-klick-native::heading :title="__($step->title)" />

    <x-klick-native::card>
        <div class="prose prose-sm dark:prose-invert max-w-none">
            @include($step->view)
        </div>
    </x-klick-native::card>

    <form method="POST" action="{{ route('klick-native.onboarding.complete', ['surface' => $surface->id(), 'step' => $step->key]) }}" data-test="onboarding-continue">
        @csrf
        <x-klick-native::button>{{ $step->capability ? __('Allow and continue') : __('I understand') }}</x-klick-native::button>
    </form>
</x-klick-native::layout>
