<!-- @format -->

# klick-deploy

[![Packagist](https://img.shields.io/packagist/v/perspikapps/klick-deploy.svg)](https://packagist.org/packages/perspikapps/klick-deploy)
[![Packagist](https://poser.pugx.org/perspikapps/klick-deploy/d/total.svg)](https://packagist.org/packages/perspikapps/klick-deploy)
[![Packagist](https://img.shields.io/packagist/l/perspikapps/klick-deploy.svg)](https://packagist.org/packages/perspikapps/klick-deploy)

A [Deployer](https://deployer.org) 8 recipe and a set of composite GitHub Actions that deploy a Laravel application to cPanel (and plain SSH) hosts, driven by a single `deploy.yml` inventory. On cPanel hosts it provisions everything a release needs: subdomain, MySQL database and user, a no-reply mailbox, `.htaccess`, crontab and `.env`.

## Installation

```bash
composer require perspikapps/klick-deploy
```

## deploy.yml

```yaml
import:
    - recipe/laravel.php
    - vendor/perspikapps/klick-deploy/src/main.php

config:
    repository: 'git@github.com:acme/app'
    crontab:jobs:
        - '* * * * * {{bin/php-artisan}} schedule:run >/dev/null 2>&1'

hosts:
    app-alpha.example.com: # alias = public domain of the app
        hostname: ssh.example.com
        remote_user: acme
        deploy_path: /home/acme/app_alpha # also the cPanel document root
        labels:
            name: App
            env: unstable
            type: cpanel
            db: mysql
            mail: smtp
            runner: self-hosted, deploy
        modules: Billing Reports
        secrets:
            APP_KEY: '%APP_KEY%'
            GITHUB_APP_KEY: 'v2:…'
```

### Labels

Labels select hosts (`env=production&type=cpanel`, see [GitHub Actions](#github-actions)) and switch tasks on. Every label is also written to `.env` as `APP_<LABEL>`.

| Label          | Effect                                                                                                                                                                                                                                  |
| -------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `env`          | `unstable` (or `unstable-*`): `migrate:fresh` + `db:seed` on every deploy, dev dependencies installed, lock released on failure. Other values migrate only, never seed. `APP_DEBUG` is `true` for `local`/`staging`, `false` otherwise. |
| `type: cpanel` | cPanel provisioning: subdomain, `.htaccess`, `chmod` writable mode, branch scoping.                                                                                                                                                     |
| `db: mysql`    | Creates database `<remote_user>_<name>_<env>` (max 64 chars) and its user (shortened to 32 chars with a hash when longer), and writes the `DB_*` settings.                                                                              |
| `mail: smtp`   | Creates `no-reply@<alias>` with a fresh password on each deploy and writes the `MAIL_*` settings.                                                                                                                                       |
| `name`         | Application name, used in database names.                                                                                                                                                                                               |
| `runner`       | `runs-on` value for the deploy job in the shipped workflows (comma-separated becomes a list).                                                                                                                                           |

Suffixed values such as `env: production-fr` keep a host out of the default `env=production` selection while still behaving like its base environment for unstable checks.

### Modules

`modules` lists the [nwidart/laravel-modules](https://github.com/nWidart/laravel-modules) modules to enable, space-separated. Only `!Name` entries means "enable all except these"; an empty or missing value enables all.

### Secrets

Each key of `secrets` is written to the remote `.env`:

- `APP_KEY: '%APP_KEY%'` takes the value of the `APP_KEY` environment variable of the deploying process (a missing variable is skipped with a warning).
- `APP_KEY: 'v2:…'` is decrypted on the host.
- `APP_KEY: { secret: 'v2:…', env: APP_KEY }` uses the encrypted value, or the environment variable when `secret` is empty.
- `- APP_KEY` (list form) or `APP_KEY:` (empty) reads the environment variable of the same name and fails if it is missing.

Encrypted values are made with `dep platform:encrypt <host>` and can only be decrypted on that host. The format is `v2:<wrapped key>:<ciphertext>`: a random AES-256 key wrapped with RSA-OAEP (SHA-256) using the host user's `~/.ssh/id_rsa` key pair, so values of any length work (a PEM private key, for example). The host needs OpenSSL 1.1.1 or newer. Values without the `v2:` prefix (raw RSA PKCS#1 v1.5, at most ~245 bytes) still decrypt with a warning; `dep platform:reencrypt <host>` prints their `v2` replacements.

## Deployer tasks

The recipe hooks into Deployer's `deploy` pipeline; run `dep tree deploy` to see the resolved order. Standalone tasks:

| Task                                      | Purpose                                                                                                      |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------------------ |
| `cpanel:teardown --branch-scope=<branch>` | Removes a per-branch preview (subdomain, database and user, mailbox, files). Refuses to run without a scope. |
| `platform:encrypt` / `platform:decrypt`   | Encrypts a value for a host / decrypts one of its secrets.                                                   |
| `platform:reencrypt`                      | Prints `v2` replacements for a host's legacy encrypted secrets.                                              |
| `platform:savepub`                        | Creates, shows or downloads the host key pair used for secrets.                                              |
| `platform:knownhosts`                     | Adds the hosts' SSH keys to the local `known_hosts`.                                                         |
| `platform:listhosts`                      | Prints the selected hosts' aliases as JSON.                                                                  |

Options added to `dep deploy`: `--app-version` (written to `VERSION`), `--branch-scope`, `--default-user-mail` and `--default-user-name` (written to `.env` for seeders).

### Per-branch previews

`--branch-scope=<branch>` suffixes the alias, `deploy_path` and database name with a short deterministic slug, so several branches can be deployed side by side from one host entry: `app-alpha.example.com` + `feature/foo-bar` gives `app-alpha-feature-fo-c6c1d9.example.com`. The alias must have at least three labels (`app-alpha.example.com`, `app.example.co.uk`); the subdomain is created under whichever cPanel account domain the alias ends with. Never pass a scope to a production or staging host: scoping doesn't check the `env` label.

### Plan hash

Before locking, `deploy:plan_verify` hashes the ordered list of tasks the `deploy` command resolves to. Set `deploy_plan_hash` (under `config:` or per host) to the logged value and any later change to the pipeline aborts the deploy before it locks, until the hash is updated. Without it the hash is only logged.

### Deployed URL

After `deploy:symlink`, `deploy:report_url` prints `##KLICK_DEPLOY_URL##https://<alias>`, which the deploy action exposes as its `deploy-url` output.

## GitHub Actions

| Action                   | Purpose                                                                                                                                                            |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `actions/list-hosts`     | Resolves the environment from the triggering event and prints the matching hosts as a JSON matrix (needs `yq` v4 and `jq`, preinstalled on GitHub-hosted runners). |
| `actions/deploy`         | Computes the version with GitVersion and runs `dep deploy` through [`tomgrv/actions/run-deployer`](https://github.com/tomgrv/actions).                             |
| `actions/unlock`         | Runs `dep deploy:unlock`.                                                                                                                                          |
| `actions/teardown`       | Runs `dep cpanel:teardown` for a branch scope.                                                                                                                     |
| `actions/run-gitversion` | Installs and runs GitVersion.                                                                                                                                      |

Environment resolution in `list-hosts`, first match wins:

1. A `/deploy` comment on a pull request, or a `pull_request` `ready_for_review`/`synchronize` event: `unstable`.
2. A `release/*` branch, or a `vX.Y.Z-suffix` tag: `staging`.
3. `main`, or a `vX.Y.Z` tag: `production`.
4. Anything else needs the `environment` input.

Selectors are `key=value` pairs joined with `&` (AND, exact match on labels; `alias=` matches the host key), or `all`.

`dist/.github/workflows/` holds ready-to-copy workflows: deploy (push, tags, `/deploy` comments from owners/members/collaborators, manual dispatch), teardown on PR close, unlock and clean. Deploys are serialized per host.

## MCP server

`mcp/` ships a Model Context Protocol server (see [`mcp/README.md`](mcp/README.md)) to list hosts, validate `deploy.yml`, resolve which environment a ref deploys to, preview a branch scope and, with a GitHub token, trigger and follow a deployment. Its host listing and `actions/list-hosts` are tested against the same cases (`tests/Fixtures/list-hosts`).

## Tests

```bash
vendor/bin/pest --testsuite=KlickDeploy   # recipe (from the monorepo root)
node --test mcp/test/*.test.mjs           # host selection: MCP and list-hosts (needs js-yaml, yq v4, jq)
```

## Security

Please report vulnerabilities privately to the maintainer through GitHub's private vulnerability reporting, not in a public issue.

## Credits

- [tomgrv](https://github.com/tomgrv)
- [deployphp](https://github.com/deployphp)
