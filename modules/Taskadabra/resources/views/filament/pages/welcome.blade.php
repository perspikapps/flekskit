<x-taskadabra::master-layout>
    <!-- Hero Section -->
    <section id="hero" class="bg-primary-100 py-16">
        <div class="container mx-auto h-96 text-center">
            <h1 class="mb-4 text-4xl font-bold md:text-6xl">
                Your
                <x-klick::typewriter
                    text="personal assistant|dedicated coach|awsome consultant|program manager|effortless trainer|exclusive guide"
                    reactive="lg"
                />
            </h1>
            <h2 class="mx-auto mb-8 w-5/6 text-xl md:text-2xl lg:w-2/3">
                Taskadabra is your personnal automation platform to acheive all your goals without reinventing the wheel
                — and so much more.
            </h2>
            <div class="mx-auto w-5/6 text-center lg:w-1/2">
                <p>Sign up free. No credit card required.</p>
                <div class="mt-8 flex flex-row justify-center space-x-4 text-white">
                    <x-klick::button
                        class="hover:bg-google rounded bg-gray-900 px-4 py-2 text-xs hover:text-white md:text-base"
                        icon="fab-google"
                    >Sign up with Google</x-klick::button>

                    <x-klick::button
                        class="hover:text-microsoft rounded bg-gray-900 px-4 py-2 text-xs hover:bg-white md:text-base"
                        icon="fab-microsoft"
                    >Sign up with Microsoft</x-klick::button>

                    <x-klick::button
                        class="hover:bg-facebook rounded bg-gray-900 px-4 py-2 text-xs hover:text-white md:text-base"
                        icon="fab-facebook"
                    >Sign up with Facebook</x-klick::button>
                </div>
                <x-klick::divider class="text-dark-600 before:border-dark-600 after:border-dark-600 py-1 lg:py-4">OR</x-klick::divider>

                <p>
                    <a href="/register">Sign up with your email address.</a>
                </p>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section class="body-font text-gray-600">
        <div class="container mx-auto flex flex-col items-center px-5 py-24 md:flex-row">
            <div class="flex flex-col items-center text-center md:items-start md:text-left">
                <h1 class="title-font mb-4 text-3xl font-medium text-gray-900 sm:text-4xl">
                    Stay tuned for product updates!
                </h1>
                <p class="mb-8 leading-relaxed">
                    Stay up-to-date with the latest news and updates from us by subscribing to our newsletter. You'll
                    receive exclusive content, special offers, and more delivered straight to your inbox.
                </p>
                <div class="flex w-full items-end justify-center md:justify-start">
                    <div class="relative mr-4 w-2/4 lg:w-full xl:w-1/2">
                        <label for="hero-field" class="text-sm leading-7 text-gray-600">Enter your email address</label>
                        <input
                            type="text"
                            id="hero-field"
                            name="hero-field"
                            class="bg-opacity-50 w-full rounded border border-gray-300 bg-gray-100 px-3 py-1 text-base leading-8 text-gray-700 transition-colors duration-200 ease-in-out outline-none focus:border-indigo-500 focus:bg-transparent focus:ring-2 focus:ring-indigo-200"
                        />
                    </div>
                    <button class="inline-flex rounded border-0 bg-indigo-500 px-6 py-2 text-lg text-white hover:bg-indigo-600 focus:outline-none">
                        Count me in!
                    </button>
                </div>
                <p class="mt-2 mb-8 w-full text-sm text-gray-500">We will not share your email with anyone else.</p>
                <div class="flex md:flex-col lg:flex-row">
                    <button class="inline-flex items-center rounded-lg bg-gray-100 px-5 py-3 hover:bg-gray-200 focus:outline-none">
                        <x-fab-google-play class="h-6 w-6" />

                        <span class="ml-4 flex flex-col items-start leading-none">
                            <span class="mb-1 text-xs text-gray-600">GET IT ON</span>
                            <span class="title-font font-medium">Google Play</span>
                        </span>
                    </button>
                    <button class="mt-0 ml-4 inline-flex items-center rounded-lg bg-gray-100 px-5 py-3 hover:bg-gray-200 focus:outline-none md:mt-4 md:ml-0 lg:mt-0 lg:ml-4">
                        <x-fab-apple class="h-8 w-8" />

                        <span class="ml-4 flex flex-col items-start leading-none">
                            <span class="mb-1 text-xs text-gray-600">Download on the</span>
                            <span class="title-font font-medium">App Store</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>
</x-taskadabra::master-layout>
