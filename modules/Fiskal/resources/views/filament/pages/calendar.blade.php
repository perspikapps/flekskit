{{-- @format --}}
<x-filament-panels::page>
    @php
        $countries = $this->countries;
        $headroom = $this->headroom;
        $cappedCountries = $countries->whereNotNull('max_days_per_fiscal_year');
    @endphp

    @if ($countries->count() < 2)
        {{-- First run: a calendar of one country has nothing to split. --}}
        <div class="mx-auto w-full max-w-xl space-y-4 rounded-xl border border-gray-200 p-6 text-center dark:border-white/10">
            <h2 class="text-lg font-semibold">Set up Fiskal</h2>

            <p class="text-sm text-gray-600 dark:text-gray-300">
                Add at least two countries — their colour, when their fiscal year starts, and a maximum
                number of days if they have one. The order you put them in becomes the order a day cycles
                through when you tap it.
            </p>

            <ol class="mx-auto max-w-sm space-y-2 text-left text-sm">
                <li class="flex items-start gap-2">
                    <span class="mt-0.5">{{ $countries->count() >= 2 ? '✓' : '1.' }}</span>
                    <span>Add your countries ({{ $countries->count() }} of 2 so far)</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-0.5">2.</span>
                    <span>Confirm how a day is attributed: the country you are in at midnight</span>
                </li>
            </ol>

            <div class="flex flex-wrap justify-center gap-2">
                <x-filament::button
                    tag="a"
                    :href="\Modules\Fiskal\Filament\Clusters\Fiskal\Resources\CountryResource::getUrl('create')"
                    class="min-h-11"
                >
                    Add a country
                </x-filament::button>

                <x-filament::button
                    tag="a"
                    color="gray"
                    :href="\Modules\Fiskal\Filament\Clusters\Fiskal\Pages\Settings::getUrl()"
                    class="min-h-11"
                >
                    Presence rule
                </x-filament::button>
            </div>
        </div>
    @else

    <div
        class="mx-auto w-full max-w-3xl space-y-4"
        x-data="fiskalCalendar()"
        x-on:fiskal-edit-refused.window="shake = null"
    >
        {{-- Month header: tap the title to jump anywhere, swipe the strip to walk months --}}
        <div class="flex items-center justify-between gap-2">
            <button
                type="button"
                wire:click="previousMonth"
                aria-label="Previous month"
                class="flex h-11 w-11 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
            >
                <x-filament::icon icon="heroicon-o-chevron-left" class="h-5 w-5" />
            </button>

            <button
                type="button"
                wire:click="togglePicker"
                class="flex min-h-11 flex-1 items-center justify-center gap-2 rounded-lg px-3 text-lg font-semibold text-gray-950 hover:bg-gray-100 dark:text-white dark:hover:bg-white/5"
            >
                {{ $this->mode === 'year' ? $this->yearLabel : $this->headingLabel }}
                <x-filament::icon icon="heroicon-o-chevron-down" class="h-4 w-4" />
            </button>

            <button
                type="button"
                wire:click="nextMonth"
                aria-label="Next month"
                class="flex h-11 w-11 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5"
            >
                <x-filament::icon icon="heroicon-o-chevron-right" class="h-5 w-5" />
            </button>
        </div>

        <div class="flex items-center justify-between gap-2">
            <x-filament::button size="sm" color="gray" wire:click="goToToday">Today</x-filament::button>

            <x-filament::button
                size="sm"
                :color="$this->mode === 'year' ? 'primary' : 'gray'"
                wire:click="toggleYearView"
            >
                Year
            </x-filament::button>
        </div>

        {{-- Month/Year picker: any month of any year in two taps --}}
        @if ($this->pickerOpen)
            <div class="rounded-xl border border-gray-200 bg-white p-3 dark:border-white/10 dark:bg-gray-900">
                <div class="mb-3 flex items-center justify-between">
                    <button
                        type="button"
                        wire:click="shiftYear(-1)"
                        aria-label="Previous year"
                        class="flex h-11 w-11 items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5"
                    >
                        <x-filament::icon icon="heroicon-o-chevron-left" class="h-4 w-4" />
                    </button>

                    <span class="text-base font-semibold">{{ $this->yearLabel }}</span>

                    <button
                        type="button"
                        wire:click="shiftYear(1)"
                        aria-label="Next year"
                        class="flex h-11 w-11 items-center justify-center rounded-full hover:bg-gray-100 dark:hover:bg-white/5"
                    >
                        <x-filament::icon icon="heroicon-o-chevron-right" class="h-4 w-4" />
                    </button>
                </div>

                <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    @foreach (range(1, 12) as $monthNumber)
                        @php
                            $key = sprintf('%s-%02d', $this->yearLabel, $monthNumber);
                            $hasEntries = in_array($key, $this->monthsWithEntries, true);
                        @endphp
                        <button
                            type="button"
                            wire:click="openMonth('{{ $key }}')"
                            class="relative flex min-h-11 items-center justify-center rounded-lg border border-gray-200 text-sm font-medium hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5 {{ $key === $this->month ? 'ring-2 ring-primary-500' : '' }}"
                        >
                            {{ DateTime::createFromFormat('!m', (string) $monthNumber)->format('M') }}
                            @if ($hasEntries)
                                <span class="absolute bottom-1 h-1.5 w-1.5 rounded-full bg-primary-500"></span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Headroom strip: what each capped country has left, live after every edit --}}
        @if ($cappedCountries->isNotEmpty())
            <div class="flex gap-2 overflow-x-auto pb-1">
                @foreach ($cappedCountries as $country)
                    @php
                        $left = $headroom[$country->id] ?? $country->max_days_per_fiscal_year;
                        $status = \Modules\Fiskal\Enums\AllowanceStatus::fromRemaining(
                            $left,
                            $country->max_days_per_fiscal_year,
                        );
                        $tone = match ($status) {
                            \Modules\Fiskal\Enums\AllowanceStatus::Green => 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-200',
                            \Modules\Fiskal\Enums\AllowanceStatus::Amber => 'bg-amber-100 text-amber-900 dark:bg-amber-500/20 dark:text-amber-200',
                            \Modules\Fiskal\Enums\AllowanceStatus::Red => 'bg-red-100 text-red-900 dark:bg-red-500/20 dark:text-red-200',
                        };
                    @endphp
                    <span class="flex shrink-0 items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium {{ $tone }}">
                        <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $country->color }}"></span>
                        {{ $country->name }} · Headroom {{ $left }}
                    </span>
                @endforeach
            </div>
        @endif

        @if ($this->mode === 'year')
            {{-- Year overview: twelve mini grids, same fill rules, tap to open --}}
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($this->year as $monthKey => $monthCells)
                    <button
                        type="button"
                        wire:click="openMonth('{{ $monthKey }}')"
                        class="rounded-lg border border-gray-200 p-2 text-left hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5"
                    >
                        <div class="mb-1 text-xs font-semibold text-gray-600 dark:text-gray-300">
                            {{ \DateTime::createFromFormat('Y-m-d', $monthKey . '-01')->format('F') }}
                        </div>
                        <div class="grid grid-cols-7 gap-0.5">
                            @foreach ($monthCells as $cell)
                                <span
                                    class="h-2 w-2 rounded-full {{ $cell->inMonth ? '' : 'opacity-0' }}"
                                    style="{{ $cell->background() }}"
                                ></span>
                            @endforeach
                        </div>
                    </button>
                @endforeach
            </div>
        @else
            {{-- Month grid, weeks starting Monday --}}
            <div
                class="select-none"
                x-on:touchstart="swipeStart($event)"
                x-on:touchend="swipeEnd($event, () => $wire.previousMonth(), () => $wire.nextMonth())"
            >
                <div class="mb-1 grid grid-cols-7 gap-1 text-center text-xs font-medium uppercase text-gray-500 dark:text-gray-400">
                    @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
                        <div>{{ $weekday }}</div>
                    @endforeach
                </div>

                <div class="grid grid-cols-7 gap-1">
                    @foreach ($this->cells as $cell)
                        <div class="flex items-center justify-center py-0.5">
                            @if (! $cell->inMonth)
                                <span class="h-11 w-11"></span>
                            @else
                                <button
                                    type="button"
                                    wire:key="day-{{ $cell->date }}"
                                    @class([
                                        'relative flex h-11 w-11 items-center justify-center text-sm font-semibold transition',
                                        'rounded-full' => ! ($cell->joinsPrevious || $cell->joinsNext),
                                        'rounded-l-full' => $cell->joinsNext && ! $cell->joinsPrevious,
                                        'rounded-r-full' => $cell->joinsPrevious && ! $cell->joinsNext,
                                        'ring-2 ring-offset-2 ring-gray-900 dark:ring-white dark:ring-offset-gray-900' => $cell->isToday,
                                    ])
                                    style="{{ $cell->style() }} min-height: 44px; min-width: 44px;"
                                    x-bind:class="shake === '{{ $cell->date }}' ? 'fiskal-shake' : ''"
                                    x-on:pointerdown="press('{{ $cell->date }}', @js($cell->isClosed))"
                                    x-on:pointerup="release('{{ $cell->date }}', @js($cell->isClosed))"
                                    x-on:pointercancel="cancel()"
                                    x-on:pointerleave="cancel()"
                                    x-on:contextmenu.prevent
                                    aria-label="{{ $cell->date }}{{ $cell->isClosed ? ' (closed period)' : '' }}"
                                >
                                    {{ $cell->dayNumber }}

                                    @if ($cell->isClosed)
                                        <x-filament::icon
                                            icon="heroicon-s-lock-closed"
                                            class="absolute right-0 top-0 h-3 w-3 text-gray-700"
                                        />
                                    @endif
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Legend --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-2 text-xs text-gray-600 dark:text-gray-300">
                @foreach ($countries as $country)
                    <span class="flex items-center gap-1.5">
                        <span class="h-3 w-3 rounded-full" style="background-color: {{ $country->color }}"></span>
                        {{ $country->name }}
                    </span>
                @endforeach

                <span class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full border-2 border-[#DC2626]"></span> Locked
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full border-2 border-dotted border-[#2563EB]"></span> Transport
                </span>
                <span class="flex items-center gap-1.5">
                    <span
                        class="h-3 w-3 rounded-full"
                        style="background-image: repeating-linear-gradient(45deg, #9CA3AF 0 3px, #D1D5DB 3px 6px);"
                    ></span>
                    Planned (hatched)
                </span>
                <span class="flex items-center gap-1.5">
                    <span class="h-3 w-3 rounded-full bg-[#DDE3EC]"></span> Closed period (pastel)
                </span>
            </div>
        @endif
    </div>
    @endif

    <style>
        @keyframes fiskal-shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-3px); }
            75% { transform: translateX(3px); }
        }

        .fiskal-shake {
            animation: fiskal-shake 0.2s ease-in-out 2;
        }

        @media (prefers-reduced-motion: reduce) {
            .fiskal-shake {
                animation: none;
            }
        }
    </style>

    @script
        <script>
            Alpine.data('fiskalCalendar', () => ({
                timer: null,
                longPressed: false,
                shake: null,
                touchX: null,

                /* A press that outlives 500ms is a long press; the tap handler
                   stands down so one gesture never fires both. A day inside a
                   closed period never starts the timer: nothing it could do is
                   allowed. */
                press(date, isClosed) {
                    this.longPressed = false

                    if (isClosed) {
                        this.refuse(date)
                        return
                    }

                    this.timer = setTimeout(() => {
                        this.longPressed = true
                        if (navigator.vibrate) {
                            navigator.vibrate(30)
                        }
                        this.$wire.longPress(date)
                    }, 500)
                },

                release(date, isClosed) {
                    clearTimeout(this.timer)

                    /* The refusal toast is the server's to send: it owns the
                       rule, and the round trip keeps one source of truth. */
                    if (isClosed) {
                        this.$wire.cycleDay(date)
                        return
                    }

                    if (this.longPressed) {
                        this.longPressed = false
                        return
                    }

                    this.$wire.cycleDay(date)
                },

                cancel() {
                    clearTimeout(this.timer)
                    this.longPressed = false
                },

                refuse(date) {
                    this.shake = date
                    setTimeout(() => (this.shake = null), 400)
                },

                swipeStart(event) {
                    this.touchX = event.changedTouches[0].clientX
                },

                swipeEnd(event, previous, next) {
                    if (this.touchX === null) return
                    const delta = event.changedTouches[0].clientX - this.touchX
                    this.touchX = null
                    if (Math.abs(delta) < 60) return
                    delta > 0 ? previous() : next()
                },
            }))
        </script>
    @endscript
</x-filament-panels::page>
