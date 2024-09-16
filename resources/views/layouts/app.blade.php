<x-master-layout>

    <!-- Page Content -->
    <main class="flex-grow">
        <div>
            <div class="py-10 mx-auto max-w-7xl sm:px-6 lg:px-8">
                {{ $slot }}
            </div>
        </div>
    </main>

    <footer class="bg-gray-500">
        {{ $footer ?? '' }}
    </footer>

</x-master-layout>
