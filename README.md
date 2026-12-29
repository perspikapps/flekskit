<!-- @format -->

# FleksKit

FleksKit is a Laravel 12 + Filament 4 monorepo that hosts several independent products (**modules**) on a shared platform, plus reusable **packages** that modules build on.

## Stack

PHP 8.4 · Laravel 12 · Filament 4 · Livewire 3 + Volt · Tailwind CSS 4 · Vite · `nwidart/laravel-modules` · Pest 4 · Pint

## Platform (`app/`)

- Jetstream/Fortify authentication, teams used as Filament tenants, Filament Shield roles and permissions.
- Two Filament panels:
    - `/app`: the user panel, scoped to the current team.
    - `/admin`: the admin panel, restricted to users with `is_admin`.
- `/` is served by the highest-priority enabled module that defines a `welcome` route.
- `/modules` is the same page on every host: it lists the modules enabled there, with the `description` from their `module.json` and a link to their `welcome` route.

## Modules (`modules/`)

| Module     | Status   | Purpose                                                                                                           |
| ---------- | -------- | ----------------------------------------------------------------------------------------------------------------- |
| SynoPkgHub | enabled  | Private Synology package catalog: GitHub release webhooks import `.spk` builds, served to DSM via per-team tokens |
| Skedulr    | disabled | Task scheduling built on the core `Task` model                                                                    |
| Taskadabra | disabled | Placeholder                                                                                                       |
| Workflow   | disabled | Placeholder                                                                                                       |

Modules are enabled in `modules_statuses.json`. A module never depends on another module, only on packages.

## Packages (`packages/perspikapps/`)

| Package               | Purpose                                                                 |
| --------------------- | ----------------------------------------------------------------------- |
| `laravel-github-app`  | GitHub App registration, OAuth, installations, signed webhooks → events |
| `filament-github-app` | Filament UI for `laravel-github-app`                                    |
| `klick-deploy`        | Deployer recipe, per-branch preview deployments, GitHub Actions, MCP    |
| `klick-ui`            | Blade/Volt UI components (`x-klick::*`) used by module landing pages    |
| `laravel-envribbon`   | Environment ribbon for non-production environments                      |

Packages are split to their own repositories by the monorepo workflows.

## Getting Started

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm ci && npm run build
php artisan serve
```

Log in at `http://localhost:8000/app` with `admin@localhost`, which is also the password. This account is an administrator; change it with the `DEFAULT_USER_*` settings before you seed a host that others can reach.

With Laravel Sail, prefix commands with `vendor/bin/sail`.

The first user who registers becomes super-admin (`SUPER_ADMIN_FIRST_USER`, on by default, see `config/filament-shield.php`). In production only the very first account of the instance qualifies, and the registration page warns that it becomes the root user: register it within `FIRST_USER_WINDOW_MINUTES` (default 10, `0` = no limit) of the first boot, or create it with `php artisan admin:reset --email=you@example.com`. After that, anyone can register, unless `REGISTRATION_INVITE_ONLY=true` limits production registration to people with a team invitation.

## Development

- Tests: `vendor/bin/pest` (suites for the core, each module and each package are declared in `phpunit.xml`).
- Browser tests with screenshots: `vendor/bin/pest --group=browser`, see [`Module.instructions.md`](.agents/instructions/Module.instructions.md).
- Formatting: `vendor/bin/pint --dirty`.
- Commits: Conventional Commits + devmoji.

## Conventions

Business logic lives in single-purpose Action classes (`handle()` only), each module prefixes its tables with its lowercase name, and every Action has a Pest Feature test. See [`.agents/prompts/architecture-guide.md`](.agents/prompts/architecture-guide.md) for the full architecture guide.

## License

MIT
