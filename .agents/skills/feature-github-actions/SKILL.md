---
name: feature-github-actions
description: Design, split, or refactor GitHub Actions under .github/actions/, including composite actions, reviewdog-based linters, action.yml metadata, README examples, and shared setup actions.
---

<!-- @format -->

# github-actions

## Description

Use this feature when creating or editing GitHub Actions for this repository, especially composite actions under `.github/actions/`, reviewdog-based validation actions, shared setup actions, or workflow-facing action documentation.

## Use For

- Creating new composite actions under `.github/actions/<name>/`.
- Splitting one action into multiple focused actions.
- Adding `action.yml`, `run.sh`, and `rdjson.jq` when output transformation is needed.
- Building reviewdog-driven actions for Composer, Pint, PHPStan, PHPMD, npm audit, or similar tooling.
- Standardizing action metadata, README usage examples, and packaging comments.
- Extracting shared setup concerns into reusable composite actions.
- Updating workflow `uses:` entries after action refactors.

## Do Not Use For

- General CI workflow logic unrelated to local action design.
- Application runtime debugging unrelated to GitHub Actions.
- Marketplace publishing steps or release automation unless explicitly requested.

## Repository Conventions

- Each action folder should include `action.yml`.
- Script-backed actions should prefer a single `run.sh` entrypoint.
- Add `rdjson.jq` only when native formatter output is not sufficient for reviewdog.
- Add `README.md` for every action folder.
- Add `LICENCE` for standalone reusable actions where this repo expects one.
- In `action.yml`, line 1 must be `# @format`.
- In `action.yml`, include `# @package tomgrv/actions/<action-name>` near the top.
- In `action.yml`, include a `author` and a `branding` block.
- README usage examples should use the action package name from `@package` in the `uses:` line.
- Prefer `shell: sh` and `#!/usr/bin/sh` unless a Bash-only feature is required.

## PHP Action Conventions

- Reuse `./packages/perspikapps/actions/setup-php` for shared PHP setup.
- Shared PHP setup should extract the PHP version from `composer.json`.
- Prefer Composer cache + `ramsey/composer-install@v3` for dependency installation.
- For reviewdog setup, expose `reviewdog-version` as an input with a default.
- For tools not guaranteed in the repo, install them in the action only if missing.

## Reviewdog Conventions

- Prefer native formatter output first: `checkstyle`, `phpmd`, `rdjson`, etc.
- Use `reviewdog/action-setup@v1` inside the action when the action invokes reviewdog directly.
- Use `-reporter=github-pr-review` for diff-scoped lint feedback unless the task requires checks.
- Use `-reporter=github-check` for whole-job or whole-file reporting like Composer validation or audits.
- Use `-filter-mode=diff_context` for code quality tools tied to changed lines.
- Use `-filter-mode=nofilter` for whole-file or audit-style diagnostics.
- Convert non-structured output to rdjson with `jq -R -s -f rdjson.jq` when needed.

## Output & Token Conventions

- **GitHub token**: Always expose as an explicit `github-token` input on every action that needs API access. Set `GH_TOKEN` or `REVIEWDOG_GITHUB_API_TOKEN` as env vars in `action.yml` from `${{ inputs.github-token }}`. Never use `github.token` directly inside `action.yml` env blocks.
- **Env vars only in action.yml**: All environment variables the script needs must be declared in the `env:` block of the `action.yml` step, not hardcoded or inferred inside the script itself (exception: the script may fall back to `$GITHUB_TOKEN` for `REVIEWDOG_GITHUB_API_TOKEN` as a runtime default).
- **GITHUB_OUTPUT pattern**: The `action.yml` run command must end with `>> "$GITHUB_OUTPUT"` so that any `printf 'key=value\n'` statements in the script are captured as step outputs. Scripts must ONLY write `key=value` lines to stdout; all other output (logs, tool output, reviewdog results) must go to stderr.
- **Reviewdog output isolation**: When piping tool output to reviewdog, always insert `tee /dev/stderr` between the tool and reviewdog so that the raw tool output is visible in the Actions log. Redirect reviewdog's own stdout to stderr with `>&2` so it does not pollute `$GITHUB_OUTPUT`. Pattern:
  ```sh
  { tool ... 2>/dev/null || true; } | tee /dev/stderr | reviewdog ... >&2
  printf 'has-changes=false\n'
  ```
- **Fix-mode tee pattern**: In fix/auto-correct mode, use `tee /dev/stderr` to both log and process tool output:
  ```sh
  CHANGED=$({ tool --fix ... 2>/dev/null || true; } | tee /dev/stderr | awk ...)
  printf 'has-changes=true\n'
  printf 'changed-files=%s\n' "$CHANGED"
  ```



- Start from the target action folder or workflow `uses:` reference and work locally from there.
- Keep actions focused: one tool or one responsibility per action when possible.
- When splitting actions, update all workflow references and remove stale combined actions.
- Keep action examples, package metadata, and folder names aligned.
- Validate shell syntax after script edits.
- After refactors, verify there are no remaining references to deprecated action paths.
- All outputs to stdout from scripts should be in `key=value` format for composite actions, and the action.yml should declare these outputs properly. Logs must be sent to stderr.
- All environment variables needed for the action should be passed explicitly from the workflow or set in the action.yml, with default value set in the script.
- Path variables must be passed as comma-separated argument and not as environment variable, defaulting to `app` if not provided. The script should handle splitting the paths as needed.
- Action must be idempotent and produce the same outputs given the same inputs, without side effects on the repository or external state.
- Composite actions must not depend on other local composite actions.
