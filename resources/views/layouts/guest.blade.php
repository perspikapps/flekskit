<x-master-layout>

    <div class="min-h-screen text-gray-900">

        {{-- <x-guest-navigation /> --}}

        {{ $slot }}

        <!-- Top Footer -->
        <footer class="px-4 py-8 text-white bg-gray-800">
            <div class="container mx-auto">
                <div class="grid grid-cols-1 gap-8 md:grid-cols-7">
                    <!-- Topic : Product -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Product</h3>
                        <ul class="mt-2 space-y-2">
                            <li><a href="#">Features</a></li>
                            <li><a href="#">Integrations</a></li>
                            <li><a href="#">Pricing</a></li>
                            <li><a href="#">Documentation</a></li>
                            <li><a href="#">Release Notes</a></li>
                        </ul>
                    </div>

                    <!-- Topic : Teams -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Teams</h3>
                        <ul class="mt-2 space-y-2">
                            <li><a href="#">Engineering</a></li>
                            <li><a href="#">Design</a></li>
                            <li><a href="#">Marketing</a></li>
                            <li><a href="#">Sales</a></li>
                            <li><a href="#">Customer Success</a></li>
                        </ul>
                    </div>

                    <!-- Topic : Industries -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Industries</h3>
                        <ul class="mt-2 space-y-2">
                            <li><a href="#">Technology</a></li>
                            <li><a href="#">Healthcare</a></li>
                            <li><a href="#">Finance</a></li>
                            <li><a href="#">Construction</a></li>
                            <li><a href="#">Government</a></li>
                        </ul>
                    </div>

                    <!-- Topic : Company -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Company</h3>
                        <ul class="mt-2 space-y-2">
                            <li><a href="#">About</a></li>
                            <li><a href="#">Careers</a></li>
                            <li><a href="#">Customers</a></li>
                            <li><a href="#">Partners</a></li>
                            <li><a href="#">Press</a></li>
                        </ul>
                    </div>

                    <!-- Topic : Resources -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Resources</h3>
                        <ul class="mt-2 space-y-2">
                            <li><a href="#">Blog</a></li>
                            <li><a href="#">Webinars</a></li>
                            <li><a href="#">Guides</a></li>
                            <li><a href="#">Support</a></li>
                            <li><a href="#">API Docs</a></li>
                        </ul>
                    </div>

                    <!-- Topic : Contact -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Contact</h3>
                        <ul class="mt-2 space-y-2">
                            <li><a href="#">Help Center</a></li>
                            <li><a href="#">Press</a></li>
                            <li><a href="#">Partnerships</a></li>
                            <li><a href="#">Affiliate Program</a></li>
                            <li><a href="#">Refer a friend</a></li>
                        </ul>
                    </div>

                    <!-- Topic : Rewards -->
                    <div class="mb-4 md:mb-0">
                        <h3 class="text-xl font-semibold">Rewards</h3>
                        <ul class="mt-2 space-y-2">
                            <li>
                                <svg xmlns="http://www.w3.org/2000/svg" class="inline-block w-6 h-6 mr-2"
                                    viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12zm-1-4a1 1 0 112 0v1a1 1 0 11-2 0v-1zm0-7a1 1 0 011 1v3a1 1 0 11-2 0V8a1 1 0 011-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                Prize Badge
                            </li>
                            <li> <svg xmlns="http://www.w3.org/2000/svg" class="inline-block w-6 h-6 mr-2"
                                    viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12zm-1-4a1 1 0 112 0v1a1 1 0 11-2 0v-1zm0-7a1 1 0 011 1v3a1 1 0 11-2 0V8a1 1 0 011-1z"
                                        clip-rule="evenodd" />
                                </svg>
                                Prize Badge</li>

                        </ul>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Bottom Footer -->
        <footer class="p-4 text-white bg-gray-900">

            <div class="container mx-auto">
                <div
                    class="flex flex-col items-start justify-between space-y-4 lg:flex-row lg:items-center lg:space-y-0">

                    <!-- Language Dropdown -->
                    {{-- <x-klick::languages
                        class="flex-none bg-gray-900 border-gray-500 hover:bg-gray-50 hover:text-gray-700 focus:bg-gray-50 active:bg-gray-50" /> --}}

                    <!-- Logo & 2 lines text -->
                    {{-- <x-klick::alaudida.badge /> --}}

                    <!-- Links -->
                    <div class="flex flex-row items-center justify-center space-x-4">
                        <a href="#" class="text-white">Terms</a>
                        <a href="#" class="text-white">Privacy</a>
                        <a href="#" class="text-white">Security</a>
                        <a href="#" class="text-white">Status</a>
                        <a href="#" class="text-white">Cookies Settings</a>
                    </div>

                    <!-- Social Network Links -->
                    <div class="flex flex-row space-x-4">
                        <a href="#" class="text-white"><x-fab-facebook class="h-7 w-7" /></a>
                        <a href="#" class="text-white"><x-fab-twitter class="h-7 w-7" /></a>
                        <a href="#" class="text-white"><x-fab-instagram class="h-7 w-7" /></a>
                        <a href="#" class="text-white"><x-fab-youtube class="h-7 w-7" /></a>
                        <a href="#" class="text-white"><x-fab-linkedin class="h-7 w-7" /></a>
                    </div>
                </div>
            </div>
        </footer>
    </div>

</x-master-layout>
