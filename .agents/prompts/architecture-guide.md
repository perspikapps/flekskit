<!-- @format -->

# FleksKit Architecture Guide

Orientation doc for AI coding agents. Read this first, then jump to the detailed guide for the area you're touching.

## What FleksKit Is

FleksKit is a Laravel 12 + Filament 4 monorepo hosting several independent products ("modules") on a shared platform, plus a set of reusable Composer/npm packages that any module can depend on.

Stack: PHP 8.4, Laravel 12, Filament 4, Livewire 3 + Volt, Tailwind CSS 4, Vite, `nwidart/laravel-modules`, `spatie/laravel-package-tools`, Pest 4 for testing, Pint for formatting.

## Two Kinds of Building Blocks

| | Modules (`modules/{Name}/`) | Packages (`packages/perspikapps/{name}/`) |
| --- | --- | --- |
| What | A business domain / product (e.g. `SynoPkgHub`, `Taskadabra`, `Skedulr`, `Workflow`) | Standalone technical functionality, reusable across modules |
| Depends on | Packages (never on other modules directly) | Only other packages, never on modules |
| Namespace | `Modules\{ModuleName}\` | `Packages\Perspikapps\{PackageName}\` |
| Detailed guide | [`Module.instructions.md`](../instructions/Module.instructions.md) | [`Package.instructions.md`](../instructions/Package.instructions.md) |
| Creation prompt | [`module-creation.md`](./module-creation.md) | [`package-create.md`](./package-create.md) |
| Update prompt | [`module-update.md`](./module-update.md) | [`package-update.md`](./package-update.md) |

Reusable GitHub composite Actions live in the published [`tomgrv/actions`](https://github.com/tomgrv/actions) repo, referenced from workflows as `tomgrv/actions/{action-name}@v2` — not vendored locally as a package here — see the `feature-github-actions` skill.

## The Action Pattern (mandatory)

All business logic lives in single-purpose Action classes with one public `handle()` method — never in controllers, Livewire components, or Filament resource classes directly. Controllers and UI layers only validate input and delegate to an Action. See [`action-create.md`](./action-create.md) / [`action-update.md`](./action-update.md) for the template and naming rules.

## Non-Negotiable Conventions

- **Table prefixes**: every module's tables use `{module_name_lowercase}_` (e.g. `synopkg_packages`). Packages prefix similarly with their own name.
- **Service providers**: every module/package has one main `{Name}ServiceProvider` built on `Spatie\LaravelPackageTools\PackageServiceProvider`.
- **Filament**: module UIs register a `{ModuleName}Plugin` and organize resources under Filament Clusters.
- **No cross-module coupling**: a module never imports another module's classes. Shared functionality is extracted into a package first.
- **Responsive UI**: mobile-first Tailwind, minimum 44×44px touch targets — required for all new views/components.
- **Tests**: every Action gets a Feature test; Pest is the testing framework (`pest-testing` skill).
- **Commits**: Conventional Commits + devmoji, enforced by commitlint — see the `commit-naming` skill.

## Mobile Surface (klick-native)

The same codebase runs as the hosted **server** surface or, with `FLEKSKIT_SURFACE=mobile`, inside a NativePHP Mobile app. A module ships part of itself to phones by declaring `surfaces.mobile` in its `module.json` (a `MobileSurface` class, `routes/mobile.php` / `routes/driver.php`, device-only migrations); everything else stays on the server. The phone is an offline-first client of the server API (signed requests, outbox, cached reads). Planning data is exchanged through `perspikapps/klick-planning` contracts, so modules never import each other. See `packages/perspikapps/klick-native/docs/MODULE_GUIDE.md`.

## Where to Look Before Writing Code

1. Check sibling files in the module/package you're editing for the established pattern — consistency with existing code beats a theoretically better approach.
2. Activate the matching skill (`laravel-best-practices`, `livewire-development`, `volt-development`, `pest-testing`, `tailwindcss-development`, `github-app-packages`, `feature-github-actions`, `commit-naming`) — see `.github/skills/`.
3. For version-specific API syntax, use the `search-docs` MCP tool (Laravel Boost) rather than relying on memory.

## Root-Level Reference

- `AGENTS.md` — Laravel Boost-generated foundational rules (package versions, tool usage, Pint/Pest workflow).
- `.github/instructions/` — directory-scoped rules (`applyTo` glob) for modules, packages, commits, and general conventions.
- `.github/skills/` — domain skills with detailed rule files.
- `docs/` — cross-cutting architecture notes (e.g. polymorphic property overlap resolution).
