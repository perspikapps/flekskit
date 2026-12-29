<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        :root { color-scheme: light dark; }
        body { font-family: system-ui, sans-serif; max-width: 32rem; margin: 0 auto; padding: 3rem 1rem; text-align: center; line-height: 1.5; }
        button { min-height: 44px; min-width: 44px; padding: 0 1.5rem; font: inherit; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <button type="button" onclick="window.close()">{{ __('Close window') }}</button>
    </main>
    @if ($success)
        <script>window.close();</script>
    @endif
</body>
</html>
