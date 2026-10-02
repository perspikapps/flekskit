# filament-flyio

A Filament 4 UI for [`laravel-flyio`](../laravel-flyio). It gives a different view to each audience, like `filament-github-app`:

| Panel | What it registers |
|---|---|
| **Superadmin** (`admin`, already restricted to administrators) | **Fly.io → Accounts**: every account with its owner. Admins can add platform accounts, and test, edit and delete accounts. From each account they open the **control panel**: apps (list and delete), and per app its machines (state, image, start / stop / restart / destroy, logs), secrets (names, set / unset), IP addresses (allocate / release), volumes and certificates. |
| **Every other panel** (tenant) | A single **Fly.io → Fly.io token** page. The tenant owner connects, updates, tests or removes the team's own Fly.io organisation token. No infrastructure is shown. |

```php
use Perspikapps\FilamentFlyio\FilamentFlyioPlugin;

$panel->plugins([FilamentFlyioPlugin::make()]);
```

- **Choosing the control panel:** `filament-flyio.admin_panel` (default `admin`) names the panel that gets it.
- **Access:** the tenant page checks `FlyAccountPolicy::manageFor` (the tenant owner or a global admin) on access and on every action.
- **Live data:** the control panel reads the Fly API directly. API failures show as notifications.

See [docs/QUICK_REFERENCE.md](docs/QUICK_REFERENCE.md).
