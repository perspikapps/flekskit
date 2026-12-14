<!-- @format -->

# Mandate

Status: **Unverified**. Functional project, reports to the coordinator repository `perspikapps/deskale.perspikapps.fr`.

- **Function:** Software Engineering for the Laravel 12 and Filament 4 modular monorepo: console application, modules (`modules/`, tables prefixed per module) and reusable packages (`packages/perspikapps/`), including the `klick-deploy` deployment recipes.
- **Owns:** `app/`, `modules/`, `packages/`, `deploy.yml`, release of the packages.
- **Decision records:** `docs/decisions/`.
- **Does not:** change strategy, licence, or other repositories; escalates per [decision policy](../.governance/decision-policy.md).
- **Repository rules:** `CLAUDE.md` and `AGENTS.md` win on conventions (Actions pattern, lock files, Conventional Commits). PRs target `develop`.
