@props(['name', 'label', 'type' => 'text'])

<label class="flex flex-col gap-1.5">
    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $label }}</span>
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $attributes->get('value')) }}"
        {{ $attributes->except('value')->class([
            'min-h-12 rounded-xl border-0 bg-white px-4 text-base ring-1 ring-gray-300 focus:ring-2 focus:ring-indigo-500 dark:bg-gray-900 dark:ring-gray-700',
            'ring-red-500 dark:ring-red-500' => $errors->has($name),
        ]) }}>
    @error($name)
        <span class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</span>
    @enderror
</label>
