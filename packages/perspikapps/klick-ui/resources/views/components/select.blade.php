@props([
'selectedOption' => 'Select an option', // The currently selected option label
'options' => [], // An associative array of available options (key => value)
'wireModel' => '', // The wire model for two-way data binding
])

<div class="relative">
    <div class="relative">
        <button @click="open = !open" class="block bg-white text-gray-700 border border-gray-300 rounded px-4 py-2 leading-tight focus:outline-none focus:border-blue-500 focus:ring" type="button">
            {{ $selectedOption }}
            <svg class="h-5 w-5 text-gray-600" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24" stroke="currentColor">
                <path d="M19 9l-7 7-7-7"></path>
            </svg>
        </button>
        <div x-show="open" @click.away="open = false" class="absolute mt-2 py-2 w-full bg-white border border-gray-300 shadow-lg">
            @foreach ($options as $optionValue => $optionLabel)
                <button @click="$dispatch('selected', '{{ $optionValue }}'); open = false;" class="block text-left px-4 py-2 text-sm text-gray-700 hover:bg-blue-500 hover:text-white w-full">
                    {{ $optionLabel }}
                </button>
            @endforeach
        </div>
    </div>
    
    <select x-cloak x-ref="select" x-show="false" wire:model="{{ $wireModel }}" x-on:selected="$refs.select.value = $event.detail">
        @foreach ($options as $optionValue => $optionLabel)
           <option value="{{ $optionValue }}">{{ $optionLabel }}</option>
        @endforeach
    </select>
</div>
