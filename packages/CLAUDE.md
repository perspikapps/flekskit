<!-- @format -->

# Working in `packages/`

Full rules: [`.github/instructions/Package.instructions.md`](../.github/instructions/Package.instructions.md). Architecture overview: [`.github/prompts/architecture-guide.md`](../.github/prompts/architecture-guide.md).

Quick facts:

- `packages/perspikapps/{package-name}/` — Composer namespace `Packages\Perspikapps\{PackageName}\`, main provider `{PackageName}ServiceProvider` on Spatie Package Tools.
- `packages/tomgrv/actions/` — reusable GitHub composite Actions, not PHP; use the `feature-github-actions` skill instead of this doc.
- A package may depend on other packages, never on a `modules/` module.
- Tests live inside the package's own `tests/Feature` / `tests/Unit` / `tests/Fixtures` — never in the root `tests/` tree.
- For the GitHub App integration packages specifically (`laravel-github-app`, `filament-github-app`), use the `github-app-packages` skill — it has authoritative naming and conventions for that pair.
