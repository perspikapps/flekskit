<!-- @format -->

# Dependencies

Status: **Unverified** (not yet reviewed by the owner). Facts below were read from this repository on 2026-12-14; items marked *unverified* could not be confirmed. The coordinator register (`perspikapps/deskale.perspikapps.fr`, `agent/dependencies.md`) holds the full cross-repository map: update both in the same change when a dependency changes.

## Consumes

| ID | Needs | From | Version or interface | Evidence |
| -- | ----- | ---- | -------------------- | -------- |
| DEP-003 | DNS for deploy hosts `taskadabra[-alpha,-beta].perspikapps.fr`, `synopkghub[-alpha,-beta].perspikapps.eu` | `infra` (`terraform/domains/`, zones moving to OVH, DR-022, DR-013, DR-025) | Hostnames in `deploy.yml`. *Unverified:* these per-host records are not in `infra` tfvars read on 2026-12-14 | `deploy.yml:15-89` |
| DEP-004 | o2switch cPanel hosting (`type: cpanel`, `basalte.o2switch.net`) | external hosting | `klick-deploy` cPanel tasks (`packages/perspikapps/klick-deploy/src/tasks/cpanel/`). `infra` DR-026 removed cPanel from Terraform and cPanel is being phased out: future of these hosts *unverified* | `deploy.yml`, klick-deploy |
| DEP-005 | Devcontainer features `tomgrv/devcontainer-features` | external | `:10` (`edgekit`, `infra` are on `:11`): drift | `.devcontainer/devcontainer.json` |
| DEP-006 | GitHub Actions `tomgrv/actions` | external | `@v4` (56 uses; `edgekit`, `infra` use `@v5`): drift | `.github/workflows/` |
| DEP-013 | CI execution: Actions billing block, to be solved by a GitHub-hosted runner set up in `infra` (owner statement 2026-12-14) | `infra` | Runner and `runs-on` labels not seen yet | _Unverified_ |

## Produces

| ID | Artefact | Interface | Known consumers |
| -- | -------- | --------- | --------------- |
| DEP-008 | Packages `klick-deploy`, `klick-ui`, `laravel-github-app`, `filament-github-app`, `laravel-envribbon` | Composer and npm metadata point at `perspikapps/<package>` repositories; synced by `manage-monorepo-split.yml` | Consumed in this repository. External consumers *unverified* |

## Cross-repository changes in flight

- DEP-007: SECURITY.md and CVD policy (DR-016, flekskit#262, open at last check, *unverified now*) must not be published before the `security@` alias exists (`infra` PR 29).
