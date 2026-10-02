<x-klick-native::layout>
    <x-klick-native::heading :title="config('app.name')" />

    <div class="flex flex-col gap-3">
        @forelse ($surfaces as $surface)
            <a href="{{ route($surface->homeRoute()) }}" class="flex min-h-14 items-center rounded-2xl bg-white px-5 font-semibold shadow-sm ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800">{{ __($surface->label()) }}</a>
        @empty
            <p class="text-sm text-gray-500">{{ __('No app module is installed on this phone.') }}</p>
        @endforelse
    </div>

    <x-slot:tabs><x-klick-native::tab-bar /></x-slot:tabs>
</x-klick-native::layout>
