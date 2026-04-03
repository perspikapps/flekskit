<x-action-section>
    <x-slot name="title">
        {{ __('Transfer Super Admin') }}
    </x-slot>

    <x-slot name="description">
        {{ __('Transfer your super admin rights to another user.') }}
    </x-slot>

    <x-slot name="content">
        <div class="max-w-xl text-sm text-gray-600 dark:text-gray-400">
            {{ __('As the super admin, you can transfer ownership to another user. Once transferred, you will immediately lose your super admin privileges.') }}
        </div>

        <div class="mt-5 col-span-6 sm:col-span-4">
            <x-label id="selectedUserId-label" for="selectedUserId" value="{{ __('Select User') }}" />
            <select
                id="selectedUserId"
                class="mt-1 block w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-md shadow-sm"
                aria-labelledby="selectedUserId-label"
                wire:model="selectedUserId"
            >
                <option value="">{{ __('— Select a user —') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                @endforeach
            </select>
            <x-input-error for="selectedUserId" class="mt-2" />
        </div>

        <div class="mt-5">
            <x-danger-button wire:click="confirmTransfer" wire:loading.attr="disabled">
                {{ __('Transfer Super Admin') }}
            </x-danger-button>
        </div>

        <!-- Transfer Confirmation Modal -->
        <x-dialog-modal wire:model.live="confirmingTransfer">
            <x-slot name="title">
                {{ __('Transfer Super Admin Rights') }}
            </x-slot>

            <x-slot name="content">
                {{ __('Are you sure you want to transfer your super admin rights? You will lose your super admin privileges immediately and cannot undo this action without the new super admin\'s help.') }}
            </x-slot>

            <x-slot name="footer">
                <x-secondary-button wire:click="$toggle('confirmingTransfer')" wire:loading.attr="disabled">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3" wire:click="transfer" wire:loading.attr="disabled">
                    {{ __('Yes, Transfer') }}
                </x-danger-button>
            </x-slot>
        </x-dialog-modal>
    </x-slot>
</x-action-section>
