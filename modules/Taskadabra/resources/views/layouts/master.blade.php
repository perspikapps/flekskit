<div class="min-h-screen text-gray-900">

    <!-- Navigation -->
    <x-taskadabra::navigation />

    <!-- Content -->
    {{ $slot }}

    <!-- Top Footer -->
    <footer class="px-4 py-8 text-white bg-gray-800">
        <div class="container mx-auto">
            <div class="grid grid-cols-1 gap-8 md:grid-cols-7">
                <!-- Topic : Product -->
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-semibold">Product</h3>
                    <ul class="mt-2 space-y-2">
                        <li><a href="{{ url('/features') }}">Features</a></li>
                        <li><a href="{{ url('/integrations') }}">Integrations</a></li>
                        <li><a href="{{ url('/pricing') }}">Pricing</a></li>
                        <li><a href="{{ url('/documentation') }}">Documentation</a></li>
                        <li><a href="{{ url('/release-notes') }}">Release Notes</a></li>
                    </ul>
                </div>

                <!-- Topic : Teams -->
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-semibold">Teams</h3>
                    <ul class="mt-2 space-y-2">
                        <li><a href="{{ url('/engineering') }}">Engineering</a></li>
                        <li><a href="{{ url('/design') }}">Design</a></li>
                        <li><a href="{{ url('/marketing') }}">Marketing</a></li>
                        <li><a href="{{ url('/sales') }}">Sales</a></li>
                        <li><a href="{{ url('/customer-success') }}">Customer Success</a></li>
                    </ul>
                </div>

                <!-- Topic : Industries -->
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-semibold">Industries</h3>
                    <ul class="mt-2 space-y-2">
                        <li><a href="{{ url('/technology') }}">Technology</a></li>
                        <li><a href="{{ url('/healthcare') }}">Healthcare</a></li>
                        <li><a href="{{ url('/finance') }}">Finance</a></li>
                        <li><a href="{{ url('/construction') }}">Construction</a></li>
                        <li><a href="{{ url('/government') }}">Government</a></li>
                    </ul>
                </div>

                <!-- Topic : Company -->
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-semibold">Company</h3>
                    <ul class="mt-2 space-y-2">
                        <li><a href="{{ url('/about') }}">About</a></li>
                        <li><a href="{{ url('/careers') }}">Careers</a></li>
                        <li><a href="{{ url('/customers') }}">Customers</a></li>
                        <li><a href="{{ url('/partners') }}">Partners</a></li>
                        <li><a href="{{ url('/press') }}">Press</a></li>
                    </ul>
                </div>

                <!-- Topic : Resources -->
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-semibold">Resources</h3>
                    <ul class="mt-2 space-y-2">
                        <li><a href="{{ url('/blog') }}">Blog</a></li>
                        <li><a href="{{ url('/webinars') }}">Webinars</a></li>
                        <li><a href="{{ url('/guides') }}">Guides</a></li>
                        <li><a href="{{ url('/support') }}">Support</a></li>
                        <li><a href="{{ url('/api-docs') }}">API Docs</a></li>
                    </ul>
                </div>

                <!-- Topic : Contact -->
                <div class="mb-4 md:mb-0">
                    <h3 class="text-xl font-semibold">Contact</h3>
                    <ul class="mt-2 space-y-2">
                        <li><a href="{{ url('/help-center') }}">Help Center</a></li>
                        <li><a href="{{ url('/press') }}">Press</a></li>
                        <li><a href="{{ url('/partnerships') }}">Partnerships</a></li>
                        <li><a href="{{ url('/affiliate-program') }}">Affiliate Program</a></li>
                        <li><a href="{{ url('/refer-a-friend') }}">Refer a friend</a></li>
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
            <div class="flex flex-col items-start justify-between space-y-4 lg:flex-row lg:items-center lg:space-y-0">

                <!-- Language Dropdown -->
                <x-klick::languages
                    class="flex-none bg-gray-900 border-gray-500 hover:bg-gray-50 hover:text-gray-700 focus:bg-gray-50 active:bg-gray-50" />

                <!-- Logo & 2 lines text -->
                <x-klick::alaudida.badge />

                <!-- Links -->
                <div class="flex flex-row items-center justify-center space-x-4">
                    <a href="{{ route('taskadabra.pages', ['page' => 'terms']) }}" class="text-white">Terms</a>
                    <a href="{{ route('taskadabra.pages', ['page' => 'privacy']) }}" class="text-white">Privacy</a>
                    <a href="{{ route('taskadabra.pages', ['page' => 'security']) }}" class="text-white">Security</a>
                    <a href="{{ route('taskadabra.pages', ['page' => 'status']) }}" class="text-white">Status</a>
                    <a href="{{ route('taskadabra.pages', ['page' => 'cookies-settings']) }}" class="text-white">Cookies Settings</a>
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
