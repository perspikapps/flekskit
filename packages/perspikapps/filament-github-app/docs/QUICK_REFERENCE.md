<!-- @format -->

# GitHub App Integration - Developer Quick Reference

## Architecture Summary

```
┌─────────────────┐    ┌──────────────────────┐    ┌─────────────────────┐
│   GithubApp     │    │ GithubAppVisibility  │    │ GithubAppInstallation    │
│ (Global)        │    │ (Pivot)              │    │ (Tenant-Scoped)     │
├─────────────────┤    ├──────────────────────┤    ├─────────────────────┤
│ id              │◄───┤ github_app_id        │    │ id                  │
│ name            │    │ module_name          │    │ app_id              │
│ client_id       │    │ tenant_id            │───►│ tenant_id           │
│ client_secret   │    │ is_enabled           │    │ user_id             │
│ webhook_secret  │    └──────────────────────┘    │ access_token        │
│ private_key     │                                │ status              │
│ is_active       │                                │ installed_at        │
│ metadata        │                                └─────────────────────┘
└─────────────────┘
```

## Permission Levels

| Role             | Property/Method                                  | Access Level             |
| ---------------- | ------------------------------------------------ | ------------------------ |
| **Global Admin** | `user.is_admin` or `user.hasRole('super_admin')` | All apps & installations |
| **Tenant Owner** | `tenant.owner().is(user)`                        | Own tenant installations |
| **Regular User** | `install.user_id === user.id`                    | Own installations only   |

## Key Operations

### 1. Limit an App to Chosen Teams

An app is open to every team by default. Limit it on its page in the administration, or in code:

```php
$app->update(['visibility' => 'private']);
app(SetGithubAppVisibility::class)->handle($app->id, $team, true);
```

### 2. Get the Apps a Team Can Use

```php
$apps = GithubApp::visibleForTenant($team)->get();
```

### 3. Tenant-Scoped Installations

```php
$installations = GithubAppInstallation::where('tenant_id', $tenantId)->get();
```

### 4. Create Installation with Tenant

```php
$installation = GithubApp::handleCallback($code, $appId, $userId, [
    'tenant_id' => $tenantId
]);
```

## Filament Resource Patterns

### Admin Panel (Global)

```php
class GithubAppResource extends Resource
{
    protected static bool $isScopedToTenant = false; // Global access

    public static function canViewAny(): bool
    {
        return auth()->user()->is_admin || auth()->user()->hasRole('super_admin');
    }
}
```

### Tenant Panel (Scoped)

```php
class GithubAppInstallationResource extends Resource
{
    protected static bool $isScopedToTenant = true; // Tenant scoped

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('tenant_id', Filament::getTenant()?->id);
    }
}
```

### Module-Specific Filtering

```php
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->whereHas('app.visibilities', function ($query) {
            $query->where('module_name', 'SynoPkgHub')
                  ->where('tenant_id', Filament::getTenant()?->id)
                  ->where('is_enabled', true);
        });
}
```

## Common Patterns

### Policy Authorization

```php
protected function isGlobalAdmin(User $user): bool
{
    return $user->hasRole('super_admin') || $user->is_admin;
}

protected function isTenantAdmin(User $user): bool
{
    $tenant = $user->current_team_id ?
        Team::find($user->current_team_id) : null;
    return $tenant?->owner()->is($user);
}
```

### Form Field for Tenant Selection

```php
TextInput::make('tenant_id')
    ->default(fn() => Filament::getTenant()?->id)
    ->disabled()
    ->dehydrated(),
```

### App Selection with Visibility

```php
Select::make('app_id')
    ->options(function () {
        return GithubApp::visibleForTenant(Filament::getTenant())->pluck('name', 'id');
    })
    ->required()
    ->searchable(),
```

## Migration Checklist

- [ ] Add `tenant_id` to installations
- [ ] Create visibility records for existing apps
- [ ] Update policies to use new permission model
- [ ] Test global admin access
- [ ] Test tenant owner access
- [ ] Test regular user access
- [ ] Verify app visibility filtering
- [ ] Test installation creation with tenant context
