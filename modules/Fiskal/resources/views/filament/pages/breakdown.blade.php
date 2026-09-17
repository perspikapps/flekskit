{{-- @format --}}
<x-filament-panels::page>
    @php
        $countries = $this->countries;
        $breakdown = $this->breakdown;
        $today = today()->toDateString();
    @endphp

    <div class="mx-auto w-full max-w-4xl space-y-6">
        {{-- Tabs --}}
        <div class="flex gap-1 overflow-x-auto rounded-lg bg-gray-100 p-1 dark:bg-white/5">
            @foreach (['month' => 'Month', 'year' => 'Calendar year', 'fiscal' => 'Fiscal year', 'estimation' => 'Estimation'] as $key => $label)
                <button
                    type="button"
                    wire:click="$set('tab', '{{ $key }}')"
                    @class([
                        'min-h-11 flex-1 whitespace-nowrap rounded-md px-3 text-sm font-medium transition',
                        'bg-white text-gray-950 shadow-sm dark:bg-gray-900 dark:text-white' => $this->tab === $key,
                        'text-gray-600 dark:text-gray-300' => $this->tab !== $key,
                    ])
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- Period selector --}}
        @if ($this->tab === 'month')
            <input
                type="month"
                wire:model.live="month"
                class="min-h-11 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900"
            />
        @elseif ($this->tab === 'year')
            <input
                type="number"
                wire:model.live="year"
                min="2000"
                max="2100"
                class="min-h-11 w-32 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900"
            />
        @elseif ($this->tab === 'fiscal')
            <div class="flex flex-wrap gap-3">
                <select
                    wire:model.live="fiscalCountryId"
                    class="min-h-11 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900"
                >
                    @foreach ($countries as $country)
                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="fiscalYearStart"
                    class="min-h-11 rounded-lg border-gray-300 text-sm dark:border-white/10 dark:bg-gray-900"
                >
                    @foreach ($this->fiscalYearOptions as $start => $label)
                        <option value="{{ $start }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if ($this->tab === 'estimation')
            @include('fiskal::filament.pages.partials.estimation', ['countries' => $countries])
        @else
            {{-- Counts per country --}}
            <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-white/10">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500 dark:bg-white/5 dark:text-gray-400">
                        <tr>
                            <th class="px-4 py-3">Country</th>
                            <th class="px-4 py-3 text-right">Actual</th>
                            <th class="px-4 py-3 text-right">Planned</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($breakdown->tallies as $tally)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="flex items-center gap-2">
                                        <span class="h-3 w-3 rounded-full" style="background-color: {{ $tally->color }}"></span>
                                        {{ $tally->name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $tally->actual }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $tally->planned }}</td>
                                <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ $tally->total() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 text-xs text-gray-600 dark:bg-white/5 dark:text-gray-300">
                        <tr>
                            <td class="px-4 py-2" colspan="4">
                                {{ $breakdown->transportDays }} transport days ·
                                {{ $breakdown->undefinedDays }} undefined (Grey) days ·
                                {{ $breakdown->totalDays }} days in period
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            @if ($this->tab === 'year')
                @livewire(
                    \Modules\Fiskal\Filament\Clusters\Fiskal\Widgets\PresenceByMonthChart::class,
                    ['year' => $this->year],
                    key('fiskal-chart-' . $this->year)
                )
            @endif

            {{-- Allowance panel: the current fiscal year of every capped country --}}
            @php
                $capped = $countries->whereNotNull('max_days_per_fiscal_year');
            @endphp

            @if ($capped->isNotEmpty())
                <div class="space-y-3">
                    <h3 class="text-sm font-semibold uppercase text-gray-500 dark:text-gray-400">Allowances</h3>

                    @foreach ($capped as $country)
                        @php
                            $fiscalYear = $country->currentFiscalYear();
                            $countryBreakdown = app(\Modules\Fiskal\Actions\BuildPresenceBreakdown::class)
                                ->forFiscalYear(auth()->id(), $fiscalYear);
                            $tally = $countryBreakdown->tallyFor($country->id);
                            $maximum = $country->max_days_per_fiscal_year;
                            $used = $tally?->total() ?? 0;
                            $remaining = $maximum - $used;
                            $status = \Modules\Fiskal\Enums\AllowanceStatus::fromRemaining($remaining, $maximum);
                            $actualPercent = $maximum > 0 ? min(100, 100 * ($tally?->actual ?? 0) / $maximum) : 0;
                            $plannedPercent = $maximum > 0 ? min(100 - $actualPercent, 100 * ($tally?->planned ?? 0) / $maximum) : 0;
                        @endphp

                        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <span class="flex items-center gap-2 font-medium">
                                    <span class="h-3 w-3 rounded-full" style="background-color: {{ $country->color }}"></span>
                                    {{ $country->name }}
                                    <span class="text-xs text-gray-500">{{ $fiscalYear->label() }}</span>
                                </span>

                                <x-filament::badge :color="$status->color()">
                                    {{ $remaining }} remaining of {{ $maximum }}
                                </x-filament::badge>
                            </div>

                            {{-- Actual solid, planned hatched, maximum as the far edge --}}
                            <div class="relative h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div
                                    class="absolute inset-y-0 left-0"
                                    style="width: {{ $actualPercent }}%; background-color: {{ $country->color }};"
                                ></div>
                                <div
                                    class="absolute inset-y-0"
                                    style="left: {{ $actualPercent }}%; width: {{ $plannedPercent }}%; background-image: repeating-linear-gradient(45deg, {{ $country->color }} 0 4px, transparent 4px 8px);"
                                ></div>
                                <div class="absolute inset-y-0 right-0 w-0.5 bg-gray-900 dark:bg-white"></div>
                            </div>

                            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                Used {{ $used }} = {{ $tally?->actual ?? 0 }} actual + {{ $tally?->planned ?? 0 }} planned
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>
