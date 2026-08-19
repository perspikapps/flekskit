<div>
    <x-synopkghub::master-layout>
        <div class="content-wrapper">
            <!-- Hero Section -->
            <section id="hero" class="py-10 text-center text-white hero-gradient">
                <div class="container px-4 mx-auto">
                    <div class="flex justify-center mb-6">
                        <div class="flex items-center justify-center bg-white rounded-full shadow-lg w-28 h-28 md:w-36 md:h-36 float-icon">
                            <x-synopkghub::icons.mark class="w-20 h-20 md:w-24 md:h-24" />
                        </div>
                    </div>
                    <h1 class="mb-4 text-4xl font-bold md:text-5xl">SynoPkgHub</h1>
                    <p class="mx-auto mb-6 text-xl md:max-w-3xl">The GitHub-powered marketplace for Synology packages
                    </p>
                    <div class="flex flex-wrap justify-center gap-4">
                        <x-klick::button size="lg" href="{{ route('register') }}" color="light"
                            class="font-semibold rounded-lg">Get Started</x-klick::button>
                        <x-klick::button size="lg" href="#how-it-works" color="light-outline"
                            class="font-semibold rounded-lg">Learn More</x-klick::button>
                    </div>
                </div>
            </section>

            <!-- Main Content Container -->
            <div class="container px-4 py-8 mx-auto">
                <!-- How It Works Section -->
                <section id="how-it-works" class="py-8">
                    <h2 class="mb-6 text-3xl font-bold text-center">How It Works</h2>
                    <div class="grid gap-8 md:grid-cols-3">
                        <!-- For Developers -->
                        <div class="p-6 transition-all bg-white rounded-lg shadow-md hover:shadow-lg hover-rise">
                            <div
                                class="flex items-center justify-center w-16 h-16 mb-4 text-white bg-[var(--spkh-brand)] rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4" />
                                </svg>
                            </div>
                            <h3 class="mb-3 text-xl font-semibold">For Developers</h3>
                            <p>Connect your GitHub repository, set up webhooks, and let SynoPkgHub automatically catalog
                                your releases as Synology packages.</p>
                        </div>

                        <!-- For Users -->
                        <div class="p-6 transition-all bg-white rounded-lg shadow-md hover:shadow-lg hover-rise">
                            <div
                                class="flex items-center justify-center w-16 h-16 mb-4 text-white bg-[var(--spkh-brand)] rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                            </div>
                            <h3 class="mb-3 text-xl font-semibold">For Users</h3>
                            <p>Add SynoPkgHub as a package source in your Synology Package Center and easily install
                                community packages with just a few clicks.</p>
                        </div>

                        <!-- API Access -->
                        <div class="p-6 transition-all bg-white rounded-lg shadow-md hover:shadow-lg hover-rise">
                            <div
                                class="flex items-center justify-center w-16 h-16 mb-4 text-white bg-[var(--spkh-brand)] rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                </svg>
                            </div>
                            <h3 class="mb-3 text-xl font-semibold">API Access</h3>
                            <p>Integrate with our REST API, compatible with Synology Package Manager, to build your own
                                tools and services around the package ecosystem.</p>
                        </div>
                    </div>
                </section>

                <!-- Key Features Section -->
                <section id="features" class="py-8 mt-4 border-t border-gray-200">
                    <h2 class="mb-6 text-3xl font-bold text-center">Key Features</h2>
                    <div class="grid gap-6 md:grid-cols-2">
                        <div class="flex p-4 bg-gray-50 rounded-lg">
                            <div class="mr-4 text-[var(--spkh-brand)]">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="mb-2 font-semibold">GitHub Integration</h3>
                                <p class="text-sm text-gray-600">Automatic package updates when you create new GitHub
                                    releases</p>
                            </div>
                        </div>
                        <div class="flex p-4 bg-gray-50 rounded-lg">
                            <div class="mr-4 text-[var(--spkh-brand)]">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="mb-2 font-semibold">Synology Compatible</h3>
                                <p class="text-sm text-gray-600">Works seamlessly with Synology Package Center as a
                                    custom source</p>
                            </div>
                        </div>
                        <div class="flex p-4 bg-gray-50 rounded-lg">
                            <div class="mr-4 text-[var(--spkh-brand)]">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="mb-2 font-semibold">Developer Dashboard</h3>
                                <p class="text-sm text-gray-600">Monitor your package statistics and webhook activity
                                </p>
                            </div>
                        </div>
                        <div class="flex p-4 bg-gray-50 rounded-lg">
                            <div class="mr-4 text-[var(--spkh-brand)]">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="mb-2 font-semibold">REST API</h3>
                                <p class="text-sm text-gray-600">Full API access for integrating with other tools and
                                    services</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Call to Action -->
                <section class="py-10 mt-8 text-center bg-[var(--spkh-brand-soft)] rounded-xl">
                    <h2 class="mb-4 text-2xl font-bold">Ready to get started?</h2>
                    <p class="mx-auto mb-6 md:max-w-2xl">Create an account today and start managing your Synology
                        packages with SynoPkgHub</p>
                    <x-klick::button size="lg" href="{{ route('register') }}" color="primary"
                        class="font-semibold rounded-lg">Create Your Account</x-klick::button>
                </section>
            </div>
        </div>
    </x-synopkghub::master-layout>
</div>