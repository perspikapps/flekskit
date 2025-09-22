<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - FleksKit</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .prose h1 { @apply text-4xl font-bold mb-6 text-gray-900; }
        .prose h2 { @apply text-2xl font-bold mt-8 mb-4 text-gray-900; }
        .prose h3 { @apply text-xl font-semibold mt-6 mb-3 text-gray-800; }
        .prose p { @apply mb-4 text-gray-700 leading-relaxed; }
        .prose ul { @apply mb-4 ml-6 list-disc; }
        .prose ol { @apply mb-4 ml-6 list-decimal; }
        .prose li { @apply mb-2 text-gray-700; }
        .prose strong { @apply font-semibold text-gray-900; }
        .prose em { @apply italic; }
        .prose code { @apply bg-gray-100 px-2 py-1 rounded text-sm font-mono; }
        .prose pre { @apply bg-gray-100 p-4 rounded mb-4 overflow-x-auto; }
        .prose blockquote { @apply border-l-4 border-gray-300 pl-4 italic text-gray-600 mb-4; }
    </style>
</head>
<body class="bg-gray-50 min-h-screen flex flex-col">
    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-4xl mx-auto px-4 py-6">
            <h1 class="text-2xl font-bold text-gray-900">FleksKit</h1>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow">
        <div class="max-w-4xl mx-auto px-4 py-12">
            <div class="prose max-w-none">
                <h1>{{ $title }}</h1>
                <div class="whitespace-pre-line">{{ $content }}</div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white">
        <div class="max-w-4xl mx-auto px-4 py-8">
            <div class="text-center">
                <nav class="space-x-6 mb-4">
                    <a href="/terms" class="text-white hover:text-gray-300 {{ $page === 'terms' ? 'font-semibold' : '' }}">Terms</a>
                    <a href="/privacy" class="text-white hover:text-gray-300 {{ $page === 'privacy' ? 'font-semibold' : '' }}">Privacy</a>
                    <a href="/security" class="text-white hover:text-gray-300 {{ $page === 'security' ? 'font-semibold' : '' }}">Security</a>
                    <a href="/status" class="text-white hover:text-gray-300 {{ $page === 'status' ? 'font-semibold' : '' }}">Status</a>
                    <a href="/cookies-settings" class="text-white hover:text-gray-300 {{ $page === 'cookies-settings' ? 'font-semibold' : '' }}">Cookies Settings</a>
                </nav>
                <p class="text-gray-400 text-sm">© {{ date('Y') }} FleksKit. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>