{{-- @format --}}
<x-filament-panels::page>
    @php
        $today = today()->toDateString();
        $country = $this->country;
    @endphp

    <div class="mx-auto w-full max-w-4xl space-y-6">
        @if ($this->countries->isEmpty())
            <p class="text-sm text-gray-500">Add a country first — fiscal periods are declared per country.</p>
        @else
            <select
                wire:model.live="countryId"
                class="min-h-11 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900"
            >
                @foreach ($this->countries as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>

            @forelse ($this->periods as $period)
                <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2 font-medium">
                                {{ $period->label() }}
                                <x-filament::badge :color="$period->isClosed() ? 'gray' : 'success'">
                                    {{ $period->status() }}
                                </x-filament::badge>
                                @if ($period->isCurrent)
                                    <x-filament::badge color="info">Current</x-filament::badge>
                                @endif
                            </div>
                            <div class="mt-0.5 text-xs text-gray-500">
                                {{ $period->fiscalYear->start }} → {{ $period->fiscalYear->end }}
                            </div>
                        </div>

                        @if ($period->isClosed())
                            <x-filament::button
                                size="sm"
                                color="gray"
                                wire:click="startReopen({{ $period->closure->id }})"
                            >
                                Reopen
                            </x-filament::button>
                        @else
                            <x-filament::button
                                size="sm"
                                wire:click="confirmClose('{{ $period->fiscalYear->start }}')"
                            >
                                Close period
                            </x-filament::button>
                        @endif
                    </div>

                    {{-- What the period holds --}}
                    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-600 dark:text-gray-300">
                        @foreach ($period->breakdown->tallies as $tally)
                            <span class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $tally->color }}"></span>
                                {{ $tally->name }} {{ $tally->total() }}
                            </span>
                        @endforeach
                        <span>Grey {{ $period->breakdown->undefinedDays }}</span>
                        <span>Transport {{ $period->breakdown->transportDays }}</span>
                    </div>

                    {{-- Close confirmation --}}
                    @if ($this->closingPeriodStart === $period->fiscalYear->start)
                        <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm dark:border-amber-500/30 dark:bg-amber-500/10">
                            <p class="font-medium">Close {{ $period->label() }}?</p>
                            <p class="mt-1 text-xs">
                                {{ $period->fiscalYear->start }} → {{ $period->fiscalYear->end }}.
                                All days in this period will become read-only for every country.
                            </p>

                            @if ($period->undefinedDays() > 0)
                                <p class="mt-1 text-xs font-medium">
                                    {{ $period->undefinedDays() }} days are still Grey and will stay that way.
                                </p>
                            @endif

                            @if ($period->includesFuture($today))
                                <p class="mt-1 text-xs font-medium">
                                    This period includes days that have not happened yet.
                                </p>
                            @endif

                            <div class="mt-3 flex gap-2">
                                <x-filament::button size="sm" wire:click="closePeriod('{{ $period->fiscalYear->start }}')">
                                    Close period
                                </x-filament::button>
                                <x-filament::button size="sm" color="gray" wire:click="cancelClose">
                                    Cancel
                                </x-filament::button>
                            </div>
                        </div>
                    @endif

                    {{-- Reopen confirmation: the label has to be typed out --}}
                    @if ($period->isClosed() && $this->reopeningClosureId === $period->closure->id)
                        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-3 text-sm dark:border-red-500/30 dark:bg-red-500/10">
                            <p class="font-medium">Reopen {{ $period->label() }}?</p>
                            <p class="mt-1 text-xs">
                                Type <strong>{{ $period->label() }}</strong> to confirm. Its days become editable again.
                            </p>

                            <input
                                type="text"
                                wire:model="reopenConfirmation"
                                placeholder="{{ $period->label() }}"
                                class="mt-2 min-h-11 w-full rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900"
                            />

                            <div class="mt-3 flex gap-2">
                                <x-filament::button size="sm" color="danger" wire:click="reopen">
                                    Reopen
                                </x-filament::button>
                                <x-filament::button size="sm" color="gray" wire:click="cancelReopen">
                                    Cancel
                                </x-filament::button>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">
                    Nothing to settle yet — record some days first and this country's fiscal years will appear here.
                </p>
            @endforelse
        @endif
    </div>
</x-filament-panels::page>
