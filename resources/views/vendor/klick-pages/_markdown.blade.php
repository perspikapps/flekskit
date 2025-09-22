<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $page->title ?? 'Page' }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .prose h1 { font-size: 2.5rem; font-weight: bold; margin-bottom: 1rem; }
        .prose h2 { font-size: 2rem; font-weight: bold; margin-top: 2rem; margin-bottom: 1rem; }
        .prose h3 { font-size: 1.5rem; font-weight: bold; margin-top: 1.5rem; margin-bottom: 0.5rem; }
        .prose p { margin-bottom: 1rem; line-height: 1.7; }
        .prose ul { margin-bottom: 1rem; padding-left: 2rem; }
        .prose li { margin-bottom: 0.5rem; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex flex-col">
        <main class="flex-grow">
            <div class="max-w-4xl mx-auto px-4 py-16">
                <div class="prose max-w-none">
                    <h1>{{ $page->title }}</h1>
                    {!! \Illuminate\Support\Str::markdown($page->content) !!}
                </div>
            </div>
        </main>
        
        <footer class="bg-gray-900 text-white p-4">
            <div class="max-w-4xl mx-auto text-center">
                <div class="space-x-4">
                    <a href="/terms" class="text-white hover:text-gray-300">Terms</a>
                    <a href="/privacy" class="text-white hover:text-gray-300">Privacy</a>
                    <a href="/security" class="text-white hover:text-gray-300">Security</a>
                    <a href="/status" class="text-white hover:text-gray-300">Status</a>
                    <a href="/cookies-settings" class="text-white hover:text-gray-300">Cookies Settings</a>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>