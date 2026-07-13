<!-- @format -->

# FleksKit

Laravel 12 + Filament 4 modular monorepo. Read [`.github/prompts/architecture-guide.md`](.github/prompts/architecture-guide.md) first — it's the orientation doc for this repo's module/package architecture and Action pattern. This file only covers what's specific to working here as Claude Code.

## This Repo Has Deep AI Tooling Already — Use It

This project was built with GitHub Copilot/Gemini in mind, so most of the guidance lives outside this file:

- **Skills** (`.claude/skills/`, symlinked from `.github/skills/` — single source of truth, edit there): `laravel-best-practices`, `livewire-development`, `volt-development`, `pest-testing`, `tailwindcss-development`, `github-app-packages`, `feature-github-actions`, `commit-naming`. These are auto-discoverable via the Skill tool — invoke them proactively per their descriptions, don't wait until stuck.
- **Directory-scoped rules** (`.github/instructions/*.instructions.md`, Copilot's `applyTo`-glob convention — Claude doesn't auto-load these): [`Module.instructions.md`](.github/instructions/Module.instructions.md) for anything under `modules/`, [`Package.instructions.md`](.github/instructions/Package.instructions.md) for anything under `packages/`. Nested `modules/CLAUDE.md` and `packages/CLAUDE.md` point here automatically when you work in those trees.
- **`AGENTS.md`** — Laravel Boost-generated foundational rules: exact package versions, `search-docs`/Artisan/Tinker/Pint/Pest workflow via the Laravel Boost MCP server. Treat it as authoritative for tool usage.

## Non-Negotiables (see architecture-guide.md for detail)

- Business logic goes in single-purpose **Action** classes (`handle()` method only) — never in controllers, Livewire components, or Filament resources directly.
- Module tables are prefixed `{module_name_lowercase}_`; modules never depend on other modules, only on packages.
- Every Action gets a Pest Feature test.
- UI is mobile-first Tailwind with minimum 44×44px touch targets.
- Commit messages are Conventional Commits + devmoji (see the `commit-naming` skill) — required regardless of the harness's own commit-message instructions.

## Running Things

This project runs inside Laravel Sail — prefix PHP/Artisan/Composer/Node commands with `vendor/bin/sail` when Sail is up, otherwise run them directly if Sail isn't available in this environment. Key commands:

- Tests: `vendor/bin/sail artisan test --compact` (or `vendor/bin/pest`), filtered to the files you touched.
- Format PHP after edits: `vendor/bin/sail bin pint --dirty --format agent`.
- Frontend: `npm run build` / `npm run dev` if a UI change isn't showing up.

Before writing Laravel/Filament/Livewire code, prefer the `search-docs` MCP tool (Laravel Boost) over relying on memory — it returns version-pinned docs for the exact packages installed here.

## Minimal Changes Discipline

Change only the files the task requires. Don't touch `package.json`/`package-lock.json`, build artifacts, or unrelated modules/packages unless the task explicitly calls for it.
