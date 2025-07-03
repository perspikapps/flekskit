<x-filament-panels::page>
    <x-filament::section>
        <div class="space-y-6">
            <form wire:submit="register" class="space-y-6">
                {{ $this->form }}

                <div class="flex items-center justify-end gap-x-3">
                    {{ $this->registerAction }}
                </div>
            </form>
        </div>
    </x-filament::section>
</x-filament-panels::page>