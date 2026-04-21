# klick-validate

GitHub Actions composite actions for PR validation in FleksKit — gates PRs on colocated docs and test updates.

## Actions

### `validate-pr-docs`

Validates that every PR touching module or package source code also includes:

- **Test updates** — PHP source changes must be accompanied by a test file change.
- **Docs updates** — Any source change under `modules/` or `packages/` must be reflected in the colocated `docs/` folder.

#### Usage

```yaml
- uses: actions/checkout@v4
  with:
    fetch-depth: 0

- name: Validate PR Docs & Tests
  uses: ./packages/perspikapps/klick-validate/actions/validate-pr-docs
  with:
    github-token: ${{ secrets.GITHUB_TOKEN }}
```

#### Inputs

| Input          | Required | Description                              |
| -------------- | -------- | ---------------------------------------- |
| `github-token` | Yes      | GitHub token for posting PR comments     |

## Requirements

- PHP 8.1+
- GitHub Actions runner

## License

MIT — part of the FleksKit ecosystem.
