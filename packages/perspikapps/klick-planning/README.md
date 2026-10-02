# klick-planning

Planning **contracts** shared by FleksKit modules. A module that owns
scheduling (e.g. `Skedulr`) implements `Planner`; a module that needs
planning data (e.g. `Telematik`, to know when a driver is on shift)
consumes `Planner` — neither imports the other.

## Contracts

| Contract | Purpose |
|---|---|
| `ProvidesWorkWindows` | Shifts of a subject (`workWindows`, `activeWorkWindow`) |
| `SchedulesWorkWindows` | Create a shift (`createWorkWindow`) |
| `ProvidesMissions` | Planned missions of a subject |
| `SchedulesMaintenance` | Plan / list maintenance on an asset |
| `Planner` | All of the above + `name()` + `supports(PlanningCapability)` |
| `DescribesTaskable` | Lets task UIs render models attached to core `App\Models\Task` |

## Registering a planner (provider side)

```php
use Perspikapps\KlickPlanning\Facades\Planning;

public function boot(): void
{
    Planning::register('skedulr', SkedulrPlanner::class);
}
```

## Consuming (client side)

```php
use Perspikapps\KlickPlanning\Contracts\Planner;
use Perspikapps\KlickPlanning\Enums\PlanningCapability;

$planner = app(Planner::class);                 // "auto": first registered, else NullPlanner
$window  = $planner->activeWorkWindow($subject, now());

if ($planner->supports(PlanningCapability::Maintenance)) {
    $planner->scheduleMaintenance($request);
}
```

`PLANNING_DRIVER` pins a specific planner when several are registered.
When no planning module is enabled, `NullPlanner` returns empty reads and
throws `PlanningCapabilityUnavailable` on writes.
