<!-- @format -->

# FleksKit

Laravel 12 + Filament 4 modular monorepo. Read [`architecture-guide.md`](prompts/architecture-guide.md) first — it's the orientation doc for this repo's module/package architecture and Action pattern. This file only covers what's specific to working here as Claude Code.

## All AI Tooling Lives in `.agents/` — Use It

This project was built with GitHub Copilot/Gemini in mind as well as Claude Code. Every tool-specific location (`.github/skills/`, `.claude/skills/`, `.github/instructions/`, `.github/prompts/`, `.gemini/`, root `CLAUDE.md`, `modules/CLAUDE.md`, `packages/CLAUDE.md`) is a symlink into this `.agents/` directory, which is the single source of truth — always edit the real file here, never a symlink.

- **Skills** (`.agents/skills/`, symlinked into both `.github/skills/` for Copilot and `.claude/skills/` for Claude Code): `laravel-best-practices`, `livewire-development`, `volt-development`, `pest-testing`, `tailwindcss-development`, `github-app-packages`, `feature-github-actions`, `commit-naming`. These are auto-discoverable via the Skill tool — invoke them proactively per their descriptions, don't wait until stuck.
- **Directory-scoped rules** (`.agents/instructions/*.instructions.md`, symlinked into `.github/instructions/` — Copilot's `applyTo`-glob convention, Claude doesn't auto-load these): [`Module.instructions.md`](instructions/Module.instructions.md) for anything under `modules/`, [`Package.instructions.md`](instructions/Package.instructions.md) for anything under `packages/`. Nested `modules/CLAUDE.md` and `packages/CLAUDE.md` (both symlinks into `.agents/`) point here automatically when you work in those trees.
- **`AGENTS.md`** (root, not moved — Laravel Boost regenerates it via `artisan boost:update`, so it stays a real file at the repo root) — foundational rules: exact package versions, `search-docs`/Artisan/Tinker/Pint/Pest workflow via the Laravel Boost MCP server. Treat it as authoritative for tool usage.
- **Gemini Code Assist** (`.agents/gemini/`, symlinked into `.gemini/`) — reviewer config and style guide for Gemini's automated PR reviews.

## Governance

This repository is a functional project of the coordinator `perspikapps/deskale.perspikapps.fr`. Read [`.governance/prompts/functional-agent.md`](../.governance/prompts/functional-agent.md), [`agent/mandate.md`](../agent/mandate.md) and [`agent/dependencies.md`](../agent/dependencies.md) before cross-repo work; update `agent/dependencies.md` in the same PR as any change to what this repo produces or consumes. This file's conventions win on conflict.

## Non-Negotiables (see architecture-guide.md for detail)

- Business logic goes in single-purpose **Action** classes (`handle()` method only) — never in controllers, Livewire components, or Filament resources directly.
- Module tables are prefixed `{module_name_lowercase}_`; modules never depend on other modules, only on packages.
- Every Action gets a Pest Feature test.
- UI is mobile-first Tailwind with minimum 44×44px touch targets.
- Commit messages are Conventional Commits + devmoji (see the `commit-naming` skill) — required regardless of the harness's own commit-message instructions.
- **Never commit a `package.json`/`composer.json` change without regenerating its lock file in the same commit.** Before committing a manifest change, run `npm ci --dry-run --package-lock-only --workspaces --include-workspace-root` and `composer validate --strict` — both are read-only. Full rules in [`lock.instructions.md`](instructions/lock.instructions.md); CI enforces the same check on every PR.

## Running Things

This project runs inside Laravel Sail — prefix PHP/Artisan/Composer/Node commands with `vendor/bin/sail` when Sail is up, otherwise run them directly if Sail isn't available in this environment. Key commands:

- Tests: `vendor/bin/sail artisan test --compact` (or `vendor/bin/pest`), filtered to the files you touched.
- Format PHP after edits: `vendor/bin/sail bin pint --dirty --format agent`.
- Frontend: `npm run build` / `npm run dev` if a UI change isn't showing up.

Before writing Laravel/Filament/Livewire code, prefer the `search-docs` MCP tool (Laravel Boost) over relying on memory — it returns version-pinned docs for the exact packages installed here.

## Minimal Changes Discipline

Change only the files the task requires. Don't touch `package.json`/`package-lock.json`, build artifacts, or unrelated modules/packages unless the task explicitly calls for it.
