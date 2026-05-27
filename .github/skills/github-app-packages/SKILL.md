---
name: github-app-packages
description: 'Quality review and development guide for the laravel-github-app and filament-github-app packages. Apply whenever writing, reviewing, or refactoring code in packages/perspikapps/laravel-github-app/ or packages/perspikapps/filament-github-app/. Covers naming conventions, action patterns, model conventions, Filament resource structure, security patterns, multi-tenant scoping, documentation standards, and UI quality requirements.'
license: MIT
metadata:
    author: perspikapps
---

<!-- @format -->

# GitHub App Packages — Quality Review Guide

Reference guide for `laravel-github-app` and `filament-github-app`. Apply whenever reading, writing, or reviewing code in those packages.

## Package Overview

| Package                           | Path                                        | Purpose                                                           |
| --------------------------------- | ------------------------------------------- | ----------------------------------------------------------------- |
| `perspikapps/laravel-github-app`  | `packages/perspikapps/laravel-github-app/`  | Core GitHub App logic: models, actions, services, webhooks, OAuth |
| `perspikapps/filament-github-app` | `packages/perspikapps/filament-github-app/` | Filament admin/user UI for managing GitHub App resources          |

---

## 1. Naming Conventions

### Class Names

Follow the [Laravel Coding Guidelines](https://xqsit94.github.io/laravel-coding-guidelines/naming-conventions.html):

| Entity    | Convention                                  | Examples                                                                                                      |
| --------- | ------------------------------------------- | ------------------------------------------------------------------------------------------------------------- |
| Models    | `PascalCase` noun                           | `GithubApp`, `GithubAppInstallation`, `GithubTarget`, `GithubRepository`, `GithubWebhookLog`, `GithubRelease` |
| Actions   | `PascalCase` verb + object/noun (no suffix) | `HandleInstallation`, `LogWebhook`, `RefreshInstallationRepositories`, `RefreshTargetInstallations`           |
| Services  | `PascalCase` noun + `Service` suffix        | `EventHandlerService`, `VisibilityManagerService`                                                             |
| Listeners | `PascalCase` noun + `Listener` suffix       | `InstallationEventListener`, `WebhookLogListener`                                                             |
| Events    | `PascalCase` noun + `Event` suffix          | `WebhookReceivedEvent`, `InstallEvent`, `GithubAppEvent`                                                      |
| Commands  | `PascalCase` verb+noun + `Command` suffix   | `SetupGithubAppCommand`                                                                                       |
| Resources | `PascalCase` model name + `Resource` suffix | `GithubAppResource`, `GithubAppInstallationResource`, `GithubApplicationResource`                             |
| Enums     | `PascalCase` keys in TitleCase              | `SyncStatus::ActiveSynced`, `SyncStatus::ActiveManual`                                                        |

### Established Entity Names (authoritative)

These are the canonical names to use throughout the packages:

- **`GithubApp`** — a registered GitHub Application (not `GithubApplication`)
- **`GithubAppInstallation`** — an App Installation on a user/organisation account (not `GithubAppInstallation`, not `GithubAppInstallation`)
- **`GithubTarget`** — an OAuth-authorised GitHub user or organisation
- **`GithubRepository`** — a repository accessible through an installation
- **`GithubWebhookLog`** — a logged incoming webhook event
- **`GithubRelease`** — a GitHub Release record

### Resource Class Names (filament-github-app)

| Common (abstract)                      | Admin (concrete)                      | Navigation label |
| -------------------------------------- | ------------------------------------- | ---------------- |
| `Common\GithubAppResource`             | `Admin\GithubAppResource`             | Applications     |
| `Common\GithubAppInstallationResource` | `Admin\GithubAppInstallationResource` | Installations    |
| `Common\GithubTargetResource`          | `Admin\GithubTargetResource`          | Targets          |
| `Common\GithubRepositoryResource`      | `Admin\GithubRepositoryResource`      | Repositories     |
| `Common\GithubWebhookLogResource`      | `Admin\GithubWebhookLogResource`      | Webhook Events   |

> **Important**: The class name `GithubAppInstallationResource` was renamed to `GithubAppInstallationResource`. Always use the final canonical names above.

---

## 2. Action Pattern

Actions contain all business logic. Keep them thin, testable, and single-purpose.

### Structure

```php
<?php

/**
 * HandleInstallation
 *
 * @description Synchronises GitHub App installation records in response to
 *              incoming `installation` webhook events.
 *
 *              Supported actions: created, deleted, edited, suspend, unsuspend.
 */

namespace Perspikapps\LaravelGithubApp\Actions;

class HandleInstallation
{
    /**
     * Process an installation webhook event.
     *
     * @param  GithubApp  $app      The GitHub App that received the webhook.
     * @param  array      $payload  Decoded webhook payload.
     * @param  string     $action   Event action (created, deleted, edited, suspend, unsuspend).
     */
    public function handle(GithubApp $app, array $payload, string $action): void
    {
        // ...
    }
}
```

### Rules

- Action classes **must** have a `handle()` method as the public entry point.
- Actions **must not** touch `Request`/`Response` objects directly.
- Extract sub-steps into `protected` methods (`handleCreated()`, `handleDeleted()`, etc.).
- Add a PHPDoc class comment describing purpose and supported sub-actions.
- Add `@param` PHPDoc for every `handle()` parameter.
- Invoke actions via `app(HandleInstallation::class)->handle(...)` — never `new HandleInstallation`.

---

## 3. Model Conventions

### Non-Auto-Increment Primary Keys

Three models use GitHub-assigned IDs as primary keys (not auto-incrementing):

```php
// GithubApp — PK = GitHub numeric App ID
protected $primaryKey = 'id';
public $incrementing = false;
protected $keyType = 'integer';

// GithubAppInstallation — PK = GitHub Installation ID
protected $primaryKey = 'id';
public $incrementing = false;
protected $keyType = 'integer';

// GithubTarget — PK = GitHub numeric user/organisation ID
protected $primaryKey = 'id';
public $incrementing = false;
protected $keyType = 'integer';
```

Always include `'id'` in `$fillable` for these models.

### Dynamic Table Names via Config

Every model resolves its table name through the package config. **Never** hardcode a table name:

```php
public function getTable(): string
{
    return config('github-app.table_names.apps', 'github_apps');
}
```

Config keys:

| Model                   | Config key                             | Default                |
| ----------------------- | -------------------------------------- | ---------------------- |
| `GithubApp`             | `github-app.table_names.apps`          | `github_apps`          |
| `GithubAppInstallation` | `github-app.table_names.installations` | `github_installations` |
| `GithubTarget`          | `github-app.table_names.targets`       | `github_targets`       |
| `GithubRepository`      | `github-app.table_names.repositories`  | `github_repositories`  |
| `GithubWebhookLog`      | `github-app.table_names.webhook_logs`  | `github_webhook_logs`  |

### Casts

Use the `casts()` method (not the `$casts` property) per Laravel 12 conventions:

```php
protected function casts(): array
{
    return [
        'metadata' => 'array',
        'token_expires_at' => 'datetime',
        'sync_status' => SyncStatus::class,
    ];
}
```

### Encrypted Secrets (`GithubApp`)

Sensitive fields (`client_secret`, `webhook_secret`, `private_key`) are encrypted at rest:

- Encryption happens in a `saving` model hook using `Crypt::encryptString()`.
- Only encrypt when the field is dirty (`isDirty()`).
- Provide `getDecrypted*()` methods (`getClientSecretDecrypted()`, etc.) for plain-text access.
- Never decrypt in the model's accessor; always use the explicit `getDecrypted*()` methods.

---

## 4. Filament Resource Structure

### Common → Admin/User Inheritance

All resources follow a three-layer pattern:

```
Resources/
├── Common/
│   └── GithubAppResource.php          # abstract, defines form() + table() + shared config
├── Admin/
│   ├── GithubAppResource.php          # extends Common, adds admin-only actions / getPages()
│   └── GithubAppResource/
│       └── Pages/
│           ├── ListGithubApps.php
│           └── EditGithubApp.php
└── User/
    └── (no resource files — user panel uses GithubConnectionsPage only)
```

- **Common** classes are `abstract` and contain all shared `form()` / `table()` / navigation config.
- **Admin** classes extend Common, override `table()` to add admin-only record actions, implement `getPages()`, and implement `canAccess()`.
- **User panel** gets no resource files — only `Pages\GithubConnectionsPage`.

### Plugin Registration

```php
// FilamentGithubAppPlugin::register()
if ($panel->getId() === 'admin') {
    $panel->resources([
        GithubAppResource::class,
        GithubTargetResource::class,
        GithubAppInstallationResource::class,
        GithubRepositoryResource::class,
        GithubWebhookLogResource::class,
    ]);
} else {
    $panel->pages([GithubConnectionsPage::class]);
}
```

### Navigation Configuration

All resources belong to the `'GitHub Integration'` navigation group:

| Resource                      | Label          | Sort | Slug                       | Icon                        |
| ----------------------------- | -------------- | ---- | -------------------------- | --------------------------- |
| GithubAppResource             | Applications   | 10   | `github-apps`              | `heroicon-o-square-2-stack` |
| GithubTargetResource          | Targets        | 20   | `github-targets`           | `heroicon-o-user-group`     |
| GithubAppInstallationResource | Installations  | 30   | `github-app-installations` | `heroicon-o-link`           |
| GithubWebhookLogResource      | Webhook Events | 50   | `github-webhook-events`    | `heroicon-o-bell`           |
| GithubRepositoryResource      | Repositories   | 40   | `github-repositories`      | `heroicon-o-code-bracket`   |

All resources set `protected static bool $isScopedToTenant = false;` in Common (tenant scoping is handled in Admin/User query overrides, not Filament's built-in scoping).

### SECRET_MASK Pattern

For fields that contain encrypted secrets (App resource), use:

```php
public const SECRET_MASK = 'xxxxxxxxxx';

// In form field:
->dehydrated(fn (?string $state): bool => filled($state) && $state !== static::SECRET_MASK)
->afterStateHydrated(function (TextInput $component, mixed $record) {
    $component->state($record?->client_secret ? static::SECRET_MASK : null);
})
```

This ensures the masked placeholder is never saved back to the database.

### Cross-Resource Links

When a form field should link to another resource record (e.g., Installation → App):

```php
Placeholder::make('app_link')
    ->label('GitHub App')
    ->content(function (?GithubAppInstallation $record): HtmlString|string {
        if (! $record?->app_id) {
            return 'N/A';
        }
        $name = $record->app?->name ?? "App #{$record->app_id}";
        try {
            $url = GithubAppResource::getUrl('edit', ['record' => $record->app_id]);
            return new HtmlString('<a href="'.e($url).'" class="text-primary-600 hover:underline">'.e($name).'</a>');
        } catch (\Throwable) {
            return $name; // graceful fallback if resource is not registered in this panel
        }
    }),
```

Always wrap `getUrl()` in a `try/catch (\Throwable)` — resources may not be registered in every panel.

---

## 5. Security Patterns

### Encrypted Fields

- `GithubApp`: `client_secret`, `webhook_secret`, `private_key` — all encrypted with `Crypt::encryptString()`.
- Decrypt only via `getClientSecretDecrypted()`, `getWebhookSecretDecrypted()`, `getPrivateKeyDecrypted()`.
- In forms, mask with `SECRET_MASK`; skip dehydration when value is the mask.

### OAuth URL Safety

- Always use `rawurlencode()` for GitHub login names inserted into URLs.
- Validate login format with `/^[a-zA-Z0-9][a-zA-Z0-9\-]{0,38}$/` before creating links.
- Use `e()` when rendering user-supplied data inside HtmlString.

### Rate Limiting

The package defines a `github-webhooks` rate limiter (60 req/min by IP) in `packageBooted()`. Don't remove or bypass it.

---

## 6. Multi-Tenant Scoping

---

## 7. Webhook Handling

### Event Flow

```
HTTP POST /github-app/webhook
  → EventHandlerService::handle()
      → fires WebhookReceivedEvent          (always, for every webhook)
          → WebhookLogListener              (logs to github_webhook_logs)
      → fires specific event (InstallEvent, ReleaseEvent, …)
          → InstallationEventListener       (for installation.* events)
          → InstallationRepositoriesListener (for installation_repositories.*)
```

- `WebhookReceivedEvent` is always fired — don't block webhook logging.
- Specific events are fired unconditionally (blocking feature was removed).
- `LogWebhook` extracts `action` (sub-action) and `target_id` from payload headers/body.

### Payload Fields

- `X-GitHub-Event` header → `event_type` in `GithubWebhookLog`
- `X-GitHub-Delivery` header → `delivery_id`
- `X-GitHub-Hook-Installation-Target-Id` header → `target_id` in `GithubWebhookLog`
- `payload.action` → `action` in `GithubWebhookLog`

---

## 8. UI Quality Standards

Apply these standards to every form, table, and action in `filament-github-app`.

### Form Fields

| Requirement                                           | How                                            |
| ----------------------------------------------------- | ---------------------------------------------- |
| Helper text on every non-obvious field                | `->helperText('...')`                          |
| Disabled for read-only/system fields                  | `->disabled()`                                 |
| `label()` when the auto-generated label is unclear    | `->label('GitHub Target ID')`                  |
| Placeholder when a nullable column can display a dash | `->placeholder('—')` or `->placeholder('N/A')` |

### Table Columns

| Requirement                                  | How                                                          |
| -------------------------------------------- | ------------------------------------------------------------ |
| `badge()` for status/type enum columns       | `->badge()` with `->color(fn($s) => match($s) {...})`        |
| `placeholder()` for nullable columns         | `->placeholder('N/A')` or `->placeholder('Still installed')` |
| `sortable()` on ID, date, and status columns | `->sortable()`                                               |
| `openUrlInNewTab()` for external GitHub URLs | `->url(...)->openUrlInNewTab()`                              |
| `label()` when column name is unclear        | `->label('Authorized At')`                                   |

### Actions

| Requirement                                                    | How                                                 |
| -------------------------------------------------------------- | --------------------------------------------------- |
| `tooltip()` on icon-only actions                               | `->tooltip('Generate a new random webhook secret')` |
| `requiresConfirmation()` on destructive or side-effect actions | `->requiresConfirmation()`                          |
| `color()` matching the action type                             | `success`, `warning`, `danger`, `gray`              |
| `icon()` on every action                                       | e.g. `'heroicon-o-arrow-path'`                      |

### Notifications

Always send a `Notification` from action handlers:

```php
->action(function ($record): void {
    try {
        app(SomeAction::class)->handle($record);
        Notification::make()->title('Done')->success()->send();
    } catch (\Throwable $e) {
        Notification::make()->title('Failed')->body($e->getMessage())->danger()->send();
    }
})
```

---

## 9. PHPDoc Standards

Every class and every public/protected method must have a PHPDoc block.

### Class-level PHPDoc

```php
/**
 * GithubAppInstallation model
 *
 * @description Represents an installation of a GitHub App for a specific user or organisation.
 *              The primary key is the GitHub-assigned installation ID (non-auto-increment).
 */
```

For actions, describe supported sub-actions in the class docblock:

```php
/**
 * HandleInstallationAction
 *
 * @description Synchronises records in response to `installation` webhooks.
 *
 *              Supported actions:
 *                - created   : create or restore installation + upsert repos.
 *                - deleted   : soft-delete installation and repos.
 *                - suspend   : mark status=suspended.
 *                - unsuspend : mark status=active.
 */
```

### Method-level PHPDoc

```php
/**
 * Upsert repository records from a webhook payload list.
 *
 * @param  GithubApp          $app           The owning GitHub App.
 * @param  GithubAppInstallation $installation  The installation these repos belong to.
 * @param  array              $repositories  Array of repository data from the GitHub payload.
 */
public function upsertRepositories(GithubApp $app, GithubAppInstallation $installation, array $repositories): void
```

### Inline Comments

Use inline comments only for non-obvious logic:

```php
// Encrypt sensitive data before saving
static::saving(function ($model) {
    if ($model->isDirty('client_secret')) {
        $model->client_secret = Crypt::encryptString($model->client_secret);
    }
});
```

---

## 10. Documentation Requirements

Each package must include the following docs under `docs/`:

| File                      | Content                                                                         |
| ------------------------- | ------------------------------------------------------------------------------- |
| `docs/README.md`          | Overview, features, installation, basic usage                                   |
| `docs/SETUP.md`           | Step-by-step setup guide (GitHub App creation, env vars, Filament registration) |
| `docs/QUICK_REFERENCE.md` | Developer reference: config keys, event list, model relationships, action map   |

`README.md` at package root must include:

- Package purpose
- Installation (`composer require perspikapps/...`)
- Quick usage example
- Link to `docs/`

---

## 11. Quality Checklist

Use this checklist when reviewing or finalising a change to these packages:

### Naming

- [ ] Model names match the canonical list (§1)
- [ ] Action classes do **not** have the `Action` suffix (e.g., `HandleInstallation`, not `HandleInstallationAction`)
- [ ] Filament resource classes end in `Resource`
- [ ] No stale names (`GithubAppInstallation*`, `GithubApplication*`)

### Code Quality

- [ ] PHPDoc on every class and public/protected method
- [ ] Inline comments only for non-obvious logic
- [ ] `helperText()` on every non-trivial form input
- [ ] `placeholder()` on nullable columns/fields
- [ ] `tooltip()` on icon-only actions
- [ ] `requiresConfirmation()` on destructive or long-running actions
- [ ] External GitHub URLs use `rawurlencode()` + login format validation
- [ ] Notifications sent on action success **and** failure

### Structure

- [ ] Common resource is `abstract`
- [ ] Admin resource extends Common, adds admin-only actions
- [ ] User panel registered via `GithubConnectionsPage` only
- [ ] Plugin registers admin resources only for `panel->getId() === 'admin'`

### Security

- [ ] Sensitive fields encrypted via `Crypt::encryptString()` in `saving` hook
- [ ] Decrypt only via `getDecrypted*()` methods
- [ ] `SECRET_MASK` used in form for masking + dehydration guard
- [ ] User-supplied data escaped with `e()` in HtmlString
- [ ] Rate limiter `github-webhooks` preserved in `packageBooted()`

### Multi-Tenancy

- [ ] `GithubConnectionsPage` loads targets scoped to current tenant
- [ ] Admin resources do **not** filter by `tenant_id`

### Database

- [ ] New DB changes are in new migration files (never edit existing migrations)
- [ ] Non-auto-increment models include `'id'` in `$fillable`
- [ ] Table names via `getTable()` → `config('github-app.table_names.*')`

### Documentation

- [ ] `docs/README.md`, `docs/SETUP.md`, `docs/QUICK_REFERENCE.md` up to date
- [ ] Package `README.md` reflects current model/action names
