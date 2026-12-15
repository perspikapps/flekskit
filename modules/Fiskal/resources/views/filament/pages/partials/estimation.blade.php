{{-- @format --}}
@php
    $estimation = $this->estimation;
    $messages = $estimation->messages(
        app(\Modules\Fiskal\Actions\BuildEstimationInput::class)->handle(auth()->id())->countries,
    );
    $banner = match ($estimation->feasibility) {
        \Modules\Fiskal\Enums\Feasibility::Fits => 'border-green-200 bg-green-50 text-green-900 dark:border-green-500/30 dark:bg-green-500/10 dark:text-green-200',
        \Modules\Fiskal\Enums\Feasibility::FitsWithAdjustments => 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200',
        \Modules\Fiskal\Enums\Feasibility::Infeasible => 'border-red-200 bg-red-50 text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-200',
    };
@endphp

<div class="space-y-6" x-data="{ matrix: false }">
    {{-- Feasibility banner --}}
    <div class="rounded-xl border p-4 {{ $banner }}">
        <div class="font-semibold">{{ $estimation->feasibility->heading() }}</div>

        @foreach ($messages as $message)
            <p class="mt-1 text-sm">{{ $message }}</p>
        @endforeach

        @if ($estimation->months === [])
            <p class="mt-1 text-sm">
                Give at least one country a maximum to see a plan for your undefined days.
            </p>
        @endif
    </div>

    {{-- One card per capped country, current fiscal year and the next --}}
    @foreach ($countries as $country)
        @php $buckets = $estimation->bucketsFor($country->id); @endphp

        @if ($buckets !== [])
            <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
                <div class="mb-3 flex items-center gap-2 font-medium">
                    <span class="h-3 w-3 rounded-full" style="background-color: {{ $country->color }}"></span>
                    {{ $country->name }}
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($buckets as $bucket)
                        @php
                            $maximum = max(1, (int) $bucket->maximum);
                            $actualPercent = min(100, 100 * $bucket->actual / $maximum);
                            $plannedPercent = min(100 - $actualPercent, 100 * $bucket->planned / $maximum);
                            $balancedPercent = min(100 - $actualPercent - $plannedPercent, 100 * $bucket->allocated / $maximum);
                        @endphp

                        <div>
                            <div class="mb-1 flex items-center justify-between text-sm">
                                <span class="font-medium">{{ $bucket->label() }}</span>
                                <x-filament::badge :color="$bucket->status()->color()">
                                    Headroom {{ $bucket->headroom() }}
                                </x-filament::badge>
                            </div>

                            <div class="relative h-3 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                                <div
                                    class="absolute inset-y-0 left-0"
                                    style="width: {{ $actualPercent }}%; background-color: {{ $country->color }};"
                                ></div>
                                <div
                                    class="absolute inset-y-0"
                                    style="left: {{ $actualPercent }}%; width: {{ $plannedPercent }}%; background-image: repeating-linear-gradient(45deg, {{ $country->color }} 0 4px, transparent 4px 8px);"
                                ></div>
                                <div
                                    class="absolute inset-y-0 opacity-40"
                                    style="left: {{ $actualPercent + $plannedPercent }}%; width: {{ $balancedPercent }}%; background-color: {{ $country->color }};"
                                ></div>
                                <div class="absolute inset-y-0 right-0 w-0.5 bg-gray-900 dark:bg-white"></div>
                            </div>

                            <dl class="mt-2 grid grid-cols-2 gap-x-4 text-xs text-gray-600 dark:text-gray-300">
                                <div class="flex justify-between"><dt>Maximum</dt><dd>{{ $bucket->maximum }}</dd></div>
                                <div class="flex justify-between"><dt>Used</dt><dd>{{ $bucket->used() }}</dd></div>
                                <div class="flex justify-between">
                                    <dt>Natural pace</dt>
                                    <dd>{{ number_format($bucket->naturalTotal, 1) }}</dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt>Balanced plan</dt>
                                    <dd>{{ $bucket->used() + $bucket->allocated }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach

    <div class="flex justify-end">
        <x-filament::button size="sm" color="gray" x-on:click="matrix = !matrix">
            <span x-text="matrix ? 'Per-country tables' : 'Plan matrix'"></span>
        </x-filament::button>
    </div>

    {{-- Plan matrix: every row sums to that month's undefined days --}}
    <div x-show="matrix" x-cloak class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
        <table class="w-full min-w-max text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500 dark:bg-white/5 dark:text-gray-400">
                <tr>
                    <th class="px-3 py-2">Month</th>
                    <th class="px-3 py-2 text-right">Undefined</th>
                    @foreach ($countries as $country)
                        <th class="px-3 py-2 text-right">{{ $country->name }}</th>
                    @endforeach
                    <th class="px-3 py-2 text-right">Unallocated</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($estimation->months as $month)
                    <tr>
                        <td class="px-3 py-2">{{ $month }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ $estimation->undefinedByMonth[$month] }}</td>
                        @foreach ($countries as $country)
                            <td class="px-3 py-2 text-right tabular-nums">
                                {{ $estimation->rows[$country->id][$month]->allocated ?? 0 }}
                            </td>
                        @endforeach
                        <td class="px-3 py-2 text-right tabular-nums">
                            {{ $estimation->unallocatedByMonth[$month] ?? 0 }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Per-country month tables --}}
    <div x-show="!matrix" class="space-y-6">
        @foreach ($countries as $country)
            @if (isset($estimation->rows[$country->id]))
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
                    <div class="flex items-center gap-2 border-b border-gray-200 px-4 py-3 font-medium dark:border-white/10">
                        <span class="h-3 w-3 rounded-full" style="background-color: {{ $country->color }}"></span>
                        {{ $country->name }}
                    </div>

                    <table class="w-full min-w-max text-sm">
                        <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500 dark:bg-white/5 dark:text-gray-400">
                            <tr>
                                <th class="px-3 py-2">Month</th>
                                <th class="px-3 py-2 text-right">Undefined (shared)</th>
                                <th class="px-3 py-2 text-right">Planned</th>
                                <th class="px-3 py-2 text-right">Historical rate</th>
                                <th class="px-3 py-2 text-right">Natural demand</th>
                                <th class="px-3 py-2 text-right">Balanced plan</th>
                                <th class="px-3 py-2 text-right">Margin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($estimation->rows[$country->id] as $month => $plan)
                                <tr>
                                    <td class="px-3 py-2">{{ $month }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $plan->undefinedDays }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $plan->planned }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">
                                        <span title="{{ $estimation->historyCaption() }}">
                                            {{ number_format($plan->rate * 100, 1) }}%
                                        </span>
                                        @if ($plan->lowData)
                                            <x-filament::badge color="gray" size="xs">Low data</x-filament::badge>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format($plan->demand, 1) }}</td>
                                    <td class="px-3 py-2 text-right font-semibold tabular-nums">{{ $plan->plan() }}</td>
                                    <td @class([
                                        'px-3 py-2 text-right tabular-nums',
                                        'text-green-600 dark:text-green-400' => $plan->margin() >= 0,
                                        'text-red-600 dark:text-red-400' => $plan->margin() < 0,
                                    ])>
                                        {{ number_format($plan->margin(), 1) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endforeach
    </div>
</div>
