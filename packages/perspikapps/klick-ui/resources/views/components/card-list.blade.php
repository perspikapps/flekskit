@props(['title' => 'Latest Entries'])

<section>
    <div class="pb-4 border-b border-gray-600">
        <h3 class="text-xl font-semibold leading-6 text-gray-800">{{ $title }}</h3>
    </div>

    <div class="relative mx-auto max-w-7xl">
        <div class="grid max-w-lg gap-12 mx-auto mt-12 lg:grid-cols-3 lg:max-w-none">
            {{ $slot }}
        </div>
    </div>
</section>