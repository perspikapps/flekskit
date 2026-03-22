<!-- @format -->

# Filament GitHub App Package

A Laravel package that provides Filament resources for managing GitHub Apps and their installations across both admin and tenant panels with advanced visibility control and multi-tenant architecture.

## Description

This package provides ready-to-use Filament resources for managing GitHub Apps and GitHub App installations in Laravel applications using the Filament admin panel. It implements a sophisticated tenant-aware architecture with module-based visibility control through the `GithubAppVisibility` pivot model.

## Architecture Overview

The package implements a three-tier architecture:

1. **GithubApp** - Tenant-agnostic GitHub App configurations
2. **GithubAppVisibility** - Pivot model controlling app visibility per tenant/module
3. **GithubAppInstall** - Tenant-scoped installations

### Permission Model

- **Global Admins** (`is_admin` property or `super_admin` role): Full access to all apps and installations
- **Tenant Owners** (tenant ownership): Full access within their owned tenant
- **Regular Users**: Access only to their own installations within their tenant, subject to visibility rules

## Features

- **Multi-Tenant Architecture**: Proper tenant isolation with visibility controls
- **Module-Based Access**: Apps are only available if the module is enabled for that tenant
- **Advanced Permission System**: Three-tier authorization (Global Admin → Tenant Owner → User)
- **Admin Panel Resources**: Global management of GitHub Apps and installations
- **Tenant Panel Resources**: Tenant-scoped GitHub App installation management
- **Automatic Resource Discovery**: Resources are automatically discovered and registered
- **Flexible Integration**: Can be extended or composed by other modules
- **Security-First**: Comprehensive access controls and policy enforcement

## Resources Included

### Admin Panel

- `GithubAppResource`: Full CRUD operations for GitHub Apps (global scope)
- `GithubAppInstallResource`: View and manage GitHub App installations across all tenants (global scope)

### User Panel

- `GithubAppResource`: Read-only list of available GitHub Apps
- `GithubAppInstallResource`: Manage GitHub App installations within tenant scope, with visibility filtering

### Admin-only Visibility

- `GithubAppVisibilityResource`: Manage tenant/module visibility rules for GitHub Apps

## Installation

This package is designed to be used within the FleksKit ecosystem and is automatically discovered through the service provider.

## Usage

### Basic Usage

Resources are automatically registered when the package is installed. The visibility system works automatically based on `GithubAppVisibility` records.

### Extending Resources

For custom implementations, you can extend the provided resources:

```php
use Perspikapps\FilamentGithubApp\Resources\Admin\GithubAppResource as BaseGithubAppResource;

class CustomGithubAppResource extends BaseGithubAppResource
{
    // Override methods as needed
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('custom_condition', true);
    }
}
```

### Setting App Visibility

To make a GitHub App available to a tenant for a specific module:

```php
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

GithubAppVisibility::create([
    'github_app_id' => 1,
    'module_name' => 'SynoPkgHub',
    'tenant_id' => 123,
    'is_enabled' => true,
]);
```

### Checking App Visibility

```php
// Check if an app is visible to a tenant for a module
$isVisible = GithubAppVisibility::isAppVisibleToTenant($appId, $moduleName, $tenantId);

// Get all visible apps for a tenant/module
$visibleApps = GithubAppVisibility::getVisibleAppsForTenant($moduleName, $tenantId);
```

## Quick Start

1. **Install the Laravel GitHub App package** (prerequisite):

```bash
composer require perspikapps/laravel-github-app
```

2. **Install this Filament package**:

```bash
composer require perspikapps/filament-github-app
```

3. **Publish configuration**:

```bash
php artisan vendor:publish --tag=filament-github-app-config
```

4. **Set up your GitHub App**:

```bash
php artisan github-app:setup --module=YourModule
```

For complete setup instructions, see the [Laravel GitHub App Setup Guide](../laravel-github-app/docs/SETUP.md).

### Create App from CLI or File

```bash
php artisan filament-github-app:create-app \
    --name="My GitHub App" \
    --client-id="your-client-id" \
    --client-secret="your-client-secret"
```

Or provide a JSON payload file:

```bash
php artisan filament-github-app:create-app --file=tests/Fixtures/github-app-create.json
```

## Documentation

- [Quick Reference](docs/QUICK_REFERENCE.md) - Developer quick reference
- [Laravel GitHub App Setup](../laravel-github-app/docs/SETUP.md) - Comprehensive setup guide

## Database Schema

The package includes the following key tables:

- `github_apps` - Global GitHub App configurations
- `github_app_installs` - Tenant-scoped installations with `tenant_id`
- `github_app_visibilities` - Pivot table controlling app access per tenant/module

## Requirements

- Laravel 11.x
- Filament 3.x
- perspikapps/laravel-github-app package
- Multi-tenant setup with team/tenant model

## License

This package is proprietary and part of the FleksKit ecosystem.
