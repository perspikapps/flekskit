<!-- @format -->

# Working in `modules/`

Full rules: [`.github/instructions/Module.instructions.md`](../.github/instructions/Module.instructions.md). Architecture overview: [`.github/prompts/architecture-guide.md`](../.github/prompts/architecture-guide.md).

Quick facts:

- Namespace `Modules\{ModuleName}\`, main provider `{ModuleName}ServiceProvider` on Spatie Package Tools.
- Tables prefixed `{module_name_lowercase}_`. Never omit the prefix.
- All business logic in `app/Actions/` classes with a single `handle()` method — controllers only validate and delegate.
- A module never imports another module's classes; shared code belongs in a `packages/` package instead.
- Filament UI registers a `{ModuleName}Plugin` and organizes resources under Clusters.
- Existing modules to check for established patterns: `Skedulr`, `SynoPkgHub`, `Taskadabra`, `Workflow`.
