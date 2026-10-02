<x-klick-native::layout :title="__('Sync')">
    <x-klick-native::heading :title="__('Sync')" :subtitle="trans_choice(':count item waiting to be sent.|:count items waiting to be sent.', $pending)" />

    <form method="POST" action="{{ route('klick-native.sync.flush') }}">
        @csrf
        <x-klick-native::button>{{ __('Send now') }}</x-klick-native::button>
    </form>

    @forelse ($dead as $item)
        <x-klick-native::card data-test="sync-dead-item">
            <div class="flex flex-col gap-1">
                <p class="font-semibold">{{ __('Could not be sent') }}</p>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $item->stream }} · {{ $item->created_at?->diffForHumans() }}</p>
                @if ($item->last_error)
                    <p class="text-sm text-red-600 dark:text-red-400">{{ $item->last_error }}</p>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-3">
                <form method="POST" action="{{ route('klick-native.sync.retry', $item) }}">
                    @csrf
                    <x-klick-native::button variant="secondary">{{ __('Retry') }}</x-klick-native::button>
                </form>
                <form method="POST" action="{{ route('klick-native.sync.discard', $item) }}">
                    @csrf
                    <x-klick-native::button variant="danger">{{ __('Discard') }}</x-klick-native::button>
                </form>
            </div>
        </x-klick-native::card>
    @empty
        <p class="text-center text-sm text-gray-500 dark:text-gray-400">{{ __('Nothing failed. All good.') }}</p>
    @endforelse

    <x-slot:tabs><x-klick-native::tab-bar /></x-slot:tabs>
</x-klick-native::layout>
