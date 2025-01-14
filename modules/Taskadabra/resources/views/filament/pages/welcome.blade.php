<x-taskadabra::master-layout>

    <!-- Hero Section -->
    <section id="hero" class="py-16 bg-primary-100">
        <div class="container mx-auto text-center h-96">
            <h1 class="mb-4 text-4xl font-bold md:text-6xl">Your <x-klick::typewriter
                    text="personal assistant|dedicated coach|awsome consultant|program manager|effortless trainer|exclusive guide"
                    reactive='lg' /> </h1>
            <h2 class="w-5/6 mx-auto mb-8 text-xl md:text-2xl lg:w-2/3">Taskadabra is your personnal automation platform
                to acheive all your goals without reinventing the wheel — and so much more.</h2>
            <div class="w-5/6 mx-auto text-center lg:w-1/2">

                <p>
                    Sign up free. No credit card required.
                </p>
                <div class="flex flex-row justify-center mt-8 space-x-4 text-white">
                    <x-klick::button
                        class="px-4 py-2 text-xs bg-gray-900 rounded hover:bg-google hover:text-white md:text-base"
                        icon="fab-google">Sign up with Google</x-klick::button>

                    <x-klick::button
                        class="px-4 py-2 text-xs bg-gray-900 rounded hover:bg-white hover:text-microsoft md:text-base"
                        icon="fab-microsoft">Sign up with Microsoft</x-klick::button>

                    <x-klick::button
                        class="px-4 py-2 text-xs bg-gray-900 rounded hover:bg-facebook hover:text-white md:text-base"
                        icon="fab-facebook">Sign up with Facebook</x-klick::button>
                </div>
                <x-klick::divider
                    class="py-1 text-dark-600 before:border-dark-600 after:border-dark-600 lg:py-4">OR</x-klick::divider>

                <p>
                    <a href="/register">Sign up with your email address.</a>
                </p>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section class="text-gray-600 body-font">
        <div class="container flex flex-col items-center px-5 py-24 mx-auto md:flex-row">
            <div class="w-5/6 mb-10 md:mb-0 md:w-1/2 lg:w-full lg:max-w-lg">
                <img class="object-cover object-center rounded" alt="hero" src="https://dummyimage.com/720x600">
            </div>
            <div
                class="flex flex-col items-center text-center md:w-1/2 md:items-start md:pl-16 md:text-left lg:flex-grow lg:pl-24">
                <h1 class="mb-4 text-3xl font-medium text-gray-900 title-font sm:text-4xl">Stay tuned for product
                    updates!</h1>
                <p class="mb-8 leading-relaxed">Stay up-to-date with the latest news and updates from us by
                    subscribing to our newsletter. You'll receive exclusive content, special offers, and more delivered
                    straight to your inbox.</p>
                <div class="flex items-end justify-center w-full md:justify-start">
                    <div class="relative w-2/4 mr-4 lg:w-full xl:w-1/2">
                        <label for="hero-field" class="text-sm leading-7 text-gray-600">Enter your email address</label>
                        <input type="text" id="hero-field" name="hero-field"
                            class="w-full px-3 py-1 text-base leading-8 text-gray-700 transition-colors duration-200 ease-in-out bg-gray-100 bg-opacity-50 border border-gray-300 rounded outline-none focus:border-indigo-500 focus:bg-transparent focus:ring-2 focus:ring-indigo-200">
                    </div>
                    <button
                        class="inline-flex px-6 py-2 text-lg text-white bg-indigo-500 border-0 rounded hover:bg-indigo-600 focus:outline-none">Count
                        me in!</button>
                </div>
                <p class="w-full mt-2 mb-8 text-sm text-gray-500">We will not share your email with anyone else.</p>
                <div class="flex md:flex-col lg:flex-row">
                    <button
                        class="inline-flex items-center px-5 py-3 bg-gray-100 rounded-lg hover:bg-gray-200 focus:outline-none">

                        <x-fab-google-play class="w-6 h-6" />

                        <span class="flex flex-col items-start ml-4 leading-none">
                            <span class="mb-1 text-xs text-gray-600">GET IT ON</span>
                            <span class="font-medium title-font">Google Play</span>
                        </span>
                    </button>
                    <button
                        class="inline-flex items-center px-5 py-3 mt-0 ml-4 bg-gray-100 rounded-lg hover:bg-gray-200 focus:outline-none md:ml-0 md:mt-4 lg:ml-4 lg:mt-0">

                        <x-fab-apple class="w-8 h-8" />

                        <span class="flex flex-col items-start ml-4 leading-none">
                            <span class="mb-1 text-xs text-gray-600">Download on the</span>
                            <span class="font-medium title-font">App Store</span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </section>
</x-taskadabra::master-layout>
