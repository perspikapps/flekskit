<!-- @format -->

# Fiskal

Day-by-day country presence tracking for people with multi-country tax residency. One tap per day on a calendar; Fiskal keeps the counts, watches the day limits, and tells you whether the rest of the year can still work out.

## The model

| Table                    | What it holds                                                            |
| ------------------------ | ------------------------------------------------------------------------ |
| `fiskal_countries`       | Name, ISO code, colour, tap-cycle order, fiscal year start, optional maximum |
| `fiskal_settings`        | Presence rule and the estimation engine's weighting                      |
| `fiskal_day_entries`     | One row per user per day: country (or Grey), locked, transport           |
| `fiskal_fiscal_closures` | Periods declared closed, per country                                     |

**Dates are calendar labels, never instants.** Every date is a `DATE` column carried as a `YYYY-MM-DD` string end to end, and `FiscalYear` does its arithmetic on those strings. The presence rule is "where were you at 00:00", so a day is a label on a calendar — turning it into a timestamp is exactly how a day slips into its neighbour when a timezone changes.

## Rules worth knowing before changing anything

**A closed period is read-only for every country.** Closures are declared per country but bite for all of them: a day inside any closure cannot be created, changed or deleted. This is enforced three deep — the UI refuses the gesture, `DayEntryObserver` refuses the write, and database triggers (written per driver for sqlite, mysql/mariadb and pgsql in `2026_09_17_000005_add_fiskal_closed_period_guard.php`) refuse anything that reaches the table another way. The delete trigger stands down when the owning user row is already gone, so deleting a user still cascades.

**Grey is reserved.** A day with no country counts for nobody, and is the pool the estimation engine allocates from. That is why `VividColor` refuses a country colour below 15% HSL saturation, and why no two countries may share one.

**The country order is the interaction.** `sort_order` is what a tap walks through, which is why the countries table is dragged rather than sorted, and why it breaks ties in the engine's rounding.

**Gestures, in priority order.** A day in a closed period refuses everything. A locked day refuses taps but unlocks on a long press. Otherwise a tap cycles Grey → country 1 → … → country N → Grey, keeping the transport flag; a long press toggles transport on a Grey day and lock on a coloured one.

## The estimation engine

`EstimatePresenceAllocation` answers one question: if nothing else changes, where will the undefined days of the rest of the year go, and can that work?

It is **joint and mutually exclusive** — a month's undefined days are one shared pool, so `sum(allocations) + unallocated == undefined days` for every month, always. It runs in four steps:

1. **Rates.** Recency-weighted history (decay per fiscal year) smoothed towards a per-country prior, normalised so each calendar month's rates sum to 1. A country with no history still gets a positive rate.
2. **Demand.** `rate × undefined days`, split across the segments of a month when it straddles a country's fiscal boundary.
3. **Water-filling.** Every `(country, fiscal year)` bucket that overflows its remaining allowance is scaled back proportionally; the freed days go to the countries whose bucket still has room, in proportion to their rate. Repeat until every cap holds. Days nobody may take become **Unallocated**.
4. **Rounding.** Largest remainder per month so the row still sums exactly, then a repair pass that moves a day out of any bucket the rounding pushed over.

The engine is **pure**: no database, no clock, no `config()` — only stdlib date handling. `BuildEstimationInput` is the only place it meets Eloquent. Results are memoised on an input fingerprint; call `EstimatePresenceAllocation::flushMemo()` after writes.

The only way to override the plan is to assign future days on the calendar. Those are hard constraints: they leave the undefined pool and consume their country's allowance. There is deliberately no per-month rate override.

## Screens

- **Calendar** — month grid, layered rendering (fill → closed-period pastel → borders), month kept in the URL as `?m=2026-09`, year overview, two-tap month picker, live headroom strip.
- **Breakdown** — month, calendar year, fiscal year and estimation tabs, stacked bar chart, allowance panels, CSV export.
- **Countries** — add, edit, drag to reorder, delete with a decision about the days left behind.
- **Fiscal periods** — close a year (warning about Grey and future days), reopen behind a typed confirmation.

## Testing

```bash
vendor/bin/pest --testsuite=Fiskal
```

The estimation engine's tests are arithmetic — no database, no factories — which is the point of keeping it pure.
