<!-- @format -->

# Laravel GitHub App Documentation

## Introduction

The `perspikapps/laravel-github-app` package provides GitHub App integration for Laravel
applications. It handles OAuth authorization, installation webhooks, repository sync, and
multi-tenant visibility — all without hardcoding your tenant model class.

## Table of Contents

- [Installation](#installation)
- [Configuration](#configuration)
- [Data Model](#data-model)
- [Models](#models)
- [Actions](#actions)
- [Scopes](#scopes)
- [Facade](#facade)

---

## Installation

### Requirements

- PHP 8.3+
- Laravel 12.x

### Steps

1. Install the package via Composer:

```bash
composer require perspikapps/laravel-github-app
```

2. Publish the configuration file:

```bash
php artisan vendor:publish --provider="Perspikapps\LaravelGithubApp\GithubAppServiceProvider" --tag="github-app-config"
```

3. Publish and run the migrations:

```bash
php artisan vendor:publish --provider="Perspikapps\LaravelGithubApp\GithubAppServiceProvider" --tag="github-app-migrations"
php artisan migrate
```

---

## Configuration

The published `config/github-app.php` contains the following sections:

### Table Names

```php
'table_names' => [
    'apps'               => 'github_apps',
    'targets'            => 'github_targets',
    'installations'      => 'github_installations',
    'repositories'       => 'github_repositories',
    'releases'           => 'github_releases',
    'webhook_logs'       => 'github_webhook_logs',
    'visibility_records' => 'github_app_visibilities',
],
```

Override any key to use a different table name.

### Tenant Relation

```php
// Eloquent relations on the User model that return the tenants the user belongs to or owns.
// A single name is accepted too.
'tenant_relation' => ['teams', 'ownedTeams'],
'current_tenant_relation' => 'currentTeam',
```

### Routes

```php
'routes' => [
    'enabled'    => true,
    'prefix'     => 'github-app',
    'middleware' => ['web', 'auth'],
    'name'       => 'github-app.',
],
```

### OAuth

```php
'oauth' => [
    'scopes'        => ['repo', 'read:user'],
    'authorize_url' => 'https://github.com/login/oauth/authorize',
    'token_url'     => 'https://github.com/login/oauth/access_token',
],
```

### Cache

```php
'cache' => [
    'enabled' => true,
    'ttl'     => 3600, // 1 hour
],
```

### Tenant Model

```php
'tenant_model' => App\Models\Team::class,
```

---

## Data Model

```
GithubApp
  └── GithubTarget          (app_id, owner_id → users)
        └── GithubAppInstallation  (target_id → github_targets.id)
              └── GithubRepository   (installation_id)
                    └── GithubRelease    (repository_id)
              └── GithubWebhookLog   (installation_id, app_id)

GithubAppVisibility          (github_app_id, polymorphic tenant)
```

### Tables

| Table                     | Key Type           | PK notes                   |
| ------------------------- | ------------------ | -------------------------- |
| `github_apps`             | Non-auto-increment | GitHub numeric App ID      |
| `github_targets`          | Non-auto-increment | GitHub numeric user/org ID |
| `github_installations`    | Non-auto-increment | GitHub Installation ID     |
| `github_repositories`     | Auto-increment     | —                          |
| `github_releases`         | Auto-increment     | —                          |
| `github_webhook_logs`     | Auto-increment     | —                          |
| `github_app_visibilities` | Auto-increment     | —                          |

---

## Models

### GithubApp

Represents a registered GitHub Application.

| Column           | Type                   | Notes                                                |
| ---------------- | ---------------------- | ---------------------------------------------------- |
| `id`             | bigint PK              | GitHub-assigned numeric App ID                       |
| `name`           | string nullable        |                                                      |
| `slug`           | string nullable unique |                                                      |
| `client_id`      | string nullable        | OAuth Client ID (`Iv1.xxx`)                          |
| `client_secret`  | text nullable          | Encrypted                                            |
| `webhook_secret` | text nullable          | Encrypted                                            |
| `private_key`    | text nullable          | Encrypted (PEM)                                      |
| `permissions`    | json nullable          |                                                      |
| `events`         | json nullable          |                                                      |
| `metadata`       | json nullable          |                                                      |
| `sync_status`    | string nullable        | `inactive-pending \| active-synced \| active-manual` |

> **Note:** `client_id` (e.g. `Iv1.xxxx`) is the OAuth identifier used for user authorization.
> The numeric `id` is the App ID used for JWT authentication. Do not confuse them.

### GithubTarget

Represents a GitHub user or organization that authorized the App via OAuth.

| Column                | Type               | Notes                                                   |
| --------------------- | ------------------ | ------------------------------------------------------- |
| `id`                  | bigint PK          | GitHub numeric target ID                                |
| `app_id`              | bigint FK          | → `github_apps.id` (cascade)                            |
| `owner_id`            | bigint nullable FK | → `users.id` (nullOnDelete); local user that authorized |
| `github_target_type`  | string             | `user` or `organization`                                |
| `github_target_login` | string nullable    | GitHub login                                            |
| `access_token`        | text nullable      | Encrypted                                               |
| `refresh_token`       | text nullable      | Encrypted                                               |
| `token_expires_at`    | timestamp nullable |                                                         |
| `metadata`            | json nullable      |                                                         |

### GithubAppInstallation

Represents an installation of a GitHub App on a user or organization account.

| Column             | Type               | Notes                                           |
| ------------------ | ------------------ | ----------------------------------------------- |
| `id`               | bigint PK          | GitHub-assigned installation ID                 |
| `target_id`        | bigint nullable FK | → `github_targets.id` (nullOnDelete)            |
| `target_login`     | string nullable    | GitHub login of installed account               |
| `access_token`     | text nullable      | Encrypted                                       |
| `refresh_token`    | text nullable      | Encrypted                                       |
| `token_expires_at` | timestamp nullable |                                                 |
| `metadata`         | json nullable      |                                                 |
| `status`           | string             | `pending \| active \| suspended \| uninstalled` |
| `installed_at`     | timestamp nullable |                                                 |
| `uninstalled_at`   | timestamp nullable |                                                 |
| `deleted_at`       | timestamp nullable | Soft deletes                                    |

### GithubRepository

Represents a GitHub repository tracked by an installation.

| Column                | Type                     | Notes                                      |
| --------------------- | ------------------------ | ------------------------------------------ |
| `id`                  | bigint auto-increment PK |                                            |
| `installation_id`     | bigint nullable FK       | → `github_installations.id` (nullOnDelete) |
| `full_name`           | string unique            | `owner/repo` format                        |
| `name`                | string nullable          |                                            |
| `description`         | text nullable            |                                            |
| `url`                 | string nullable          |                                            |
| `allowed_event_types` | json nullable            | Null = all events allowed                  |
| `deleted_at`          | timestamp nullable       | Soft deletes                               |

### GithubRelease

Represents a GitHub release for a tracked repository.

| Column          | Type                     | Notes                                |
| --------------- | ------------------------ | ------------------------------------ |
| `id`            | bigint auto-increment PK |                                      |
| `repository_id` | bigint FK                | → `github_repositories.id` (cascade) |
| `release_tag`   | string                   |                                      |
| `release_url`   | string                   |                                      |
| `metadata`      | json nullable            |                                      |

### GithubWebhookLog

Records every incoming webhook event.

| Column            | Type                     | Notes                                  |
| ----------------- | ------------------------ | -------------------------------------- |
| `id`              | bigint auto-increment PK |                                        |
| `app_id`          | bigint FK                | → `github_apps.id` (cascade)           |
| `installation_id` | bigint nullable          |                                        |
| `repository_id`   | bigint nullable          |                                        |
| `event_type`      | string                   | `X-GitHub-Event` header                |
| `action`          | string nullable          | Webhook sub-action (e.g. `created`)    |
| `target_id`       | bigint nullable          | `X-Github-Hook-Installation-Target-Id` |
| `delivery_id`     | string nullable          | `X-GitHub-Delivery` header             |
| `payload`         | json nullable            |                                        |

### GithubAppVisibility

The tenants that may use a **private** GitHub App. A public app (`github_apps.visibility`, the default for new apps) is
open to every tenant, new ones included, and ignores these records.

| Column          | Type                     | Notes                                          |
| --------------- | ------------------------ | ---------------------------------------------- |
| `id`            | bigint auto-increment PK |                                                |
| `github_app_id` | bigint FK                | → `github_apps.id` (cascade delete)            |
| `tenant_type`   | string                   | Polymorphic morph class                        |
| `tenant_id`     | bigint                   | Polymorphic tenant ID                          |
| `enabled`       | boolean                  | `false` = soft-disabled; record kept for audit |

---

## Actions

All business logic lives in action classes. Invoke via the service container:

```php
app(HandleInstallation::class)->handle($app, $payload, $action);
```

| Action                            | Description                                                     |
| --------------------------------- | --------------------------------------------------------------- |
| `AuthorizeApp`                    | Generates OAuth URL; handles callback and stores `GithubTarget` |
| `GetAuthorizationUrl`             | Returns the GitHub OAuth authorization URL                      |
| `HandleInstallation`              | Processes `installation.*` webhook events                       |
| `LogWebhook`                      | Persists an incoming webhook to `GithubWebhookLog`              |
| `ResolveAccountTarget`            | Finds or creates the target of an account and gives it an owner |
| `RefreshTargetInstallations`      | Pulls existing installations from the GitHub API for a target   |
| `RefreshToken`                    | Refreshes an expired OAuth token                                |
| `RegisterInstallation`            | Stores an installation once GitHub confirms the user has access |
| `DisconnectAccount`               | Revokes a person's access on GitHub and erases their tokens     |
| `CreateInstallationToken`         | Returns a short-lived installation token, cached until expiry   |
| `SetWebhookSecret`                | Generates and stores a new webhook secret                       |
| `SyncGithubAppConfig`             | Syncs app configuration from `config/github-app.php`            |
| `RefreshInstallationRepositories` | Syncs repository list from a GitHub installation                |

---

## Installation tokens

```php
// Every repository of the installation, or only the named ones (without the owner).
$token = app(CreateInstallationToken::class)->handle($repository->installation, [$repository->name]);
```

Throws a `RuntimeException` when the app has no private key or GitHub refuses.

---

## Disconnecting an account

```php
Gate::authorize('disconnect', $target); // the person who connected it, or an administrator
app(DisconnectAccount::class)->handle($target);
```

The account and the organisations it brought disappear from the team. The app stays installed on GitHub, so what
already runs, such as an import, keeps running until the app is uninstalled there. When GitHub cannot be reached, the
Action throws and changes nothing.

---

## Who manages GitHub Apps

The policies ask the `manage-github-apps` gate, which allows users whose `is_admin` attribute is true.
Redefine it in your application's service provider to use your own roles:

```php
Gate::define('manage-github-apps', fn (User $user) => $user->hasRole('admin'));
```

---

## Teams on or off

`Perspikapps\LaravelGithubApp\GithubApp::tenantModel()` is the one check, for code and screens. It returns the class in
`config('github-app.tenant_model')`, or `null` when teams are off: when that setting is `null`, or when it is a Jetstream
team model and Jetstream's team feature is off.

| | Teams on | Teams off |
| --- | --- | --- |
| GitHub Apps | Public ones, and private ones limited to the team | All |
| Connected accounts | Those connected in the team | Each person's own |
| New connections | Belong to the current team | Belong to the person |

Switching teams on later keeps earlier connections with their owner, until they connect again from a team.

---

## Scopes

### `GithubApp::visibleForTenant($tenant)`

Returns public apps, and private apps with an enabled `GithubAppVisibility` record for the given tenant.

```php
// Returns the apps $team may use
GithubApp::visibleForTenant($team)->where('name', 'like', 'Deploy%')->get();
```

### `GithubTarget::visibleForTenant($tenant)`

Returns the GitHub accounts and organisations that were connected **in** this tenant, provided that the tenant
may use the app and the person who connected them still belongs to it (`config('github-app.tenant_relation')`).

- A connection belongs to the tenant the person was working in when they opened the connection link
  (`config('github-app.current_tenant_relation')`). Connecting again from another tenant moves it there.
- The connection is refused when that tenant may not use the app.
- In a personal tenant (Jetstream's `personal_team`), only the person who connected the account sees it.
- An organisation follows the connection of the first person who installed the app there, or who connected
  afterwards with access to it. Without such a person, no tenant sees it.
- Accounts connected before this rule have no tenant: only their owner sees them, until they connect again.

The scope decides what a person can pick, not what already runs: code that holds an installation keeps using it.

```php
GithubTarget::visibleForTenant($team)->with('installations')->get();
```

---

## Facade

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

$apps = GithubApp::getApps();
$url  = GithubApp::getAuthorizationUrl($appId);
```
