# Quick reference

| Class | Purpose |
|---|---|
| `FilamentFlyioPlugin` | Registers `Resources/Admin/FlyAccountResource` on `filament-flyio.admin_panel`, and `Pages/FlyTokenPage` everywhere else |
| `Resources/Common/FlyAccountResource` | Shared form (`accountFields()`), with a write-only token and table columns |
| `Resources/Admin/FlyAccountResource` | All accounts, an owner filter, *Apps*, *Test connection*, *Delete* |
| `…/Pages/ManageFlyApps` | Apps of an account (live), delete app |
| `…/Pages/ManageFlyApp` | Tabs: Machines, Secrets, IP addresses, Volumes, Certificates |
| `Widgets/*TableWidget` | Live tables (Filament custom data) with their actions |
| `Pages/FlyTokenPage` | Tenant owner: connect, update, test and remove the team token |
| `Concerns/FlyAccountActions` | Shared *Test connection* and *Delete* actions |

Configuration (`config/filament-flyio.php`):

- `admin_panel`: default `admin`
- `navigation_group`: default `Fly.io`
