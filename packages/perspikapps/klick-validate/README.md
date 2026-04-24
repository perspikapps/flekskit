# klick-validate

Validation and CI actions for the FleksKit monorepo.

## Actions

### `actions/split-package`

Splits a monorepo package subdirectory using `splitsh-lite` and opens a pull request on the package's origin repository.

**Inputs**

| Input | Required | Default | Description |
|---|---|---|---|
| `package_directory` | yes | — | Relative path to the package directory from the repo root |
| `repository_organization` | yes | — | GitHub org/user owning the origin repository |
| `repository_name` | yes | — | Origin repository name |
| `user_name` | yes | — | Git author name for the split commit |
| `user_email` | yes | — | Git author email for the split commit |
| `token` | yes | — | GitHub token with `contents` and `pull_requests` write permissions |
| `target_branch` | no | `main` | Branch to target in the PR |
| `sync_branch` | no | `sync/from-monorepo` | Branch pushed to the origin repo |
