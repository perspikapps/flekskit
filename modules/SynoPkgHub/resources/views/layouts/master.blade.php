@vite(Module::getModulePath('SynoPkgHub') . 'resources/assets/css/app.css')

<div class="flex flex-col min-h-screen text-gray-900">

    <!-- Navigation - Fixed Header -->
    <x-synopkghub::header-layout />

    <!-- Content - Main Area -->
    <div class="flex-grow">
        {{ $slot }}
    </div>

    <x-synopkghub::footer-layout />

</div>