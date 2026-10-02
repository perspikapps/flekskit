@props(['variant' => 'primary', 'type' => 'submit'])

<button type="{{ $type }}" {{ $attributes->class([
    'inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl px-4 text-base font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-60',
    'bg-indigo-600 text-white hover:bg-indigo-700 focus-visible:ring-indigo-500' => $variant === 'primary',
    'bg-white text-gray-900 ring-1 ring-gray-300 hover:bg-gray-50 focus-visible:ring-gray-400 dark:bg-gray-900 dark:text-gray-100 dark:ring-gray-700' => $variant === 'secondary',
    'bg-red-600 text-white hover:bg-red-700 focus-visible:ring-red-500' => $variant === 'danger',
]) }}>
    {{ $slot }}
</button>
