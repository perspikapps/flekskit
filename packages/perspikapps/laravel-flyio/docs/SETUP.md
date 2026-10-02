# Setup

## Install

The package is a local path package of this monorepo. Require it:

```bash
composer require perspikapps/laravel-flyio
```

The service provider is auto-discovered. It does the following:

- merges `config/flyio.php`
- runs the `flyio_accounts` migration
- binds the `Flyio` facade
- registers `FlyAccountPolicy`

To publish the config: `php artisan vendor:publish --tag=laravel-flyio-config`.

## Configuration (`config/flyio.php`)

| Key | Default | Purpose |
|---|---|---|
| `api.machines` / `api.graphql` / `api.logs` | Fly public endpoints | API URLs |
| `api.registry` | `registry.fly.io` | Image registry |
| `table_names.accounts` | `flyio_accounts` | Accounts table |
| `auth_provider_model.fqcn` | `App\Models\User` | User model the policy recognises |
| `builder.image` / `builder.guest` / `builder.timeout` | `moby/buildkit:v0.16.0` / performance-2x, 4 GB / 1200 s | BuildKit machine |
| `defaults.concurrency` | 50 / 100 requests | `MachineConfig::httpService()` concurrency |

## Accounts

1. Create an org-scoped token: `fly tokens create org <org>`.
2. Save the account:

```php
(new SaveFlyAccount)->handle(['name' => 'Acme', 'org_slug' => 'acme', 'api_token' => $token], $team); // team account
(new SaveFlyAccount)->handle([...]);                                                                  // platform account
```

- The token is encrypted and hidden from serialisation.
- On update, a blank token keeps the stored one, and the owner never changes.

## Vetoing deletions

Applications that use an account can refuse its deletion. Return `false` from a `deleting` listener; `DeleteFlyAccount` then throws `FlyException`:

```php
FlyAccount::deleting(fn (FlyAccount $account) => $account->isInUse() ? false : null);
```
