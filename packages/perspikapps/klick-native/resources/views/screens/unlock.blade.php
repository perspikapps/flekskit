<x-klick-native::layout :title="__('Unlock')">
    <x-klick-native::heading :title="__('Unlock')" :subtitle="__('Confirm it is you to continue.')" />

    @if ($biometrics)
        <x-klick-native::button type="button" id="biometric-unlock" data-test="unlock-biometric">{{ __('Use Face ID / fingerprint') }}</x-klick-native::button>
        @push('klick-native.scripts')
            <script>
                document.getElementById('biometric-unlock').addEventListener('click', async () => {
                    const token = document.querySelector('meta[name=csrf-token]').content;
                    const start = await fetch(@json(route('klick-native.unlock.biometric')), { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } }).then(r => r.json());
                    if (!start.id) return;
                    for (let i = 0; i < 60; i++) {
                        await new Promise(r => setTimeout(r, 500));
                        const status = await fetch(@json(url('klick-native/unlock/biometric')) + '/' + start.id, { headers: { 'Accept': 'application/json' } }).then(r => r.json());
                        if (status.status === 'unlocked') return location.assign(status.redirect);
                        if (status.status === 'refused') return;
                    }
                });
            </script>
        @endpush
    @endif

    <x-klick-native::card>
        <form method="POST" action="{{ route('klick-native.unlock.pin') }}" class="flex flex-col gap-4" data-test="unlock-pin">
            @csrf
            <x-klick-native::input name="pin" type="password" :label="__('PIN')" inputmode="numeric" autocomplete="current-password" pattern="[0-9]*" autofocus />
            <x-klick-native::button data-test="unlock-submit">{{ __('Unlock') }}</x-klick-native::button>
        </form>
    </x-klick-native::card>
</x-klick-native::layout>
