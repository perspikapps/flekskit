{{-- @format --}}
<x-filament-panels::page>
    <form wire:submit="save" class="mx-auto w-full max-w-3xl space-y-6">
        {{ $this->form }}

        <div class="flex justify-end">
            <x-filament::button type="submit" class="min-h-11">Save</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
