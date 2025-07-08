<!-- @format -->

# Laravel GitHub App

A Laravel package for GitHub App registration and management. This package provides a complete solution for registering and managing GitHub Apps in your Laravel application.

[![PHP Version](https://img.shields.io/packagist/php-v/perspikapps/laravel-github-app.svg)](https://packagist.org/packages/perspikapps/laravel-github-app)
[![License](https://img.shields.io/packagist/l/perspikapps/laravel-github-app.svg)](https://github.com/perspikapps/laravel-github-app/blob/master/LICENSE)

## Features

- **Multi-Tenant Architecture**: Complete tenant isolation with visibility controls
- **GithubAppVisibility System**: Module-based app access control per tenant
- **Three-Tier Authorization**: Global Admin → Tenant Owner → User permission model
- Filament-agnostic, works with any Laravel application
- Register and manage multiple GitHub Apps (tenant-agnostic)
- Store app registrations and tenant-scoped installations in separate tables
- Support for OAuth flows and installation callbacks
- Enhanced webhook event handling and validation
- Installation-specific webhook secrets
- Typed event dispatching for different GitHub events
- Encrypted storage for sensitive data (tokens, secrets)
- Support for adding metadata to each app registration and installation
- Comprehensive policy-based authorization system
- Support for querying installs by tenant and metadata

## Installation

### Prerequisites

- PHP 8.1 or higher
- Laravel 10.x or 11.x

### Via Composer

```bash
composer require perspikapps/laravel-github-app
```

### Publish the config and migrations

```bash
# Publish configuration
php artisan vendor:publish --tag="github-app-config"

# Publish migrations
php artisan vendor:publish --tag="github-app-migrations"
```

### Run the migrations

```bash
php artisan migrate
```

## Usage

For detailed information about each feature, check the documentation:

- [Webhook Events](./docs/webhooks.md) - Information about receiving and processing GitHub webhook events

## Quick Start

1. **Install the package** via Composer
2. **Publish and configure** the package configuration
3. **Set up environment variables** for your GitHub App
4. **Run the setup command** to initialize the GitHub App

```bash
# Install
composer require perspikapps/laravel-github-app

# Publish config
php artisan vendor:publish --tag=github-app-config

# Setup your GitHub App
php artisan github-app:setup --module=YourModule
```

For detailed setup instructions, see [Setup Guide](docs/SETUP.md).

## Multi-Tenant Architecture

This package implements a sophisticated multi-tenant architecture with three core models:

### Models Overview

1. **GithubApp** - Tenant-agnostic GitHub App configurations
2. **GithubAppVisibility** - Pivot model controlling app visibility per tenant/module
3. **GithubAppInstall** - Tenant-scoped installations

### Permission System

- **Global Admins** (`is_admin` property or `super_admin` role): Full access to all apps and installations
- **Tenant Owners** (tenant ownership via `$tenant->owner()->is($user)`): Full access within their owned tenant
- **Regular Users**: Access only to their own installations within their tenant, subject to visibility rules

### Working with Visibility

```php
use Perspikapps\LaravelGithubApp\Models\GithubAppVisibility;

// Make an app visible to a tenant for a specific module
GithubAppVisibility::create([
    'github_app_id' => 1,
    'module_name' => 'SynoPkgHub',
    'tenant_id' => 123,
    'is_enabled' => true,
]);

// Check if an app is visible to a tenant
$isVisible = GithubAppVisibility::isAppVisibleToTenant($appId, $moduleName, $tenantId);

// Get all visible apps for a tenant/module
$visibleApps = GithubAppVisibility::getVisibleAppsForTenant($moduleName, $tenantId);
```

### Tenant-Scoped Operations

```php
// Create installation with tenant context
$installation = GithubApp::handleCallback(
    $request->code,
    $appId,
    auth()->id(),
    ['tenant_id' => auth()->user()->current_team_id] // Include tenant_id
);

// Get installations for a specific tenant
$installations = GithubAppInstall::where('tenant_id', $tenantId)->get();

// Check if app is installed for a tenant
$isInstalled = GithubApp::isInstalledForTenant($appId, $tenantId);
```

### Register a GitHub App

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

// Register a new GitHub app
$app = GithubApp::registerApp([
    'name' => 'My GitHub App',
    'client_id' => 'your-client-id',
    'client_secret' => 'your-client-secret',
    'webhook_secret' => 'your-webhook-secret', // optional
    'app_id' => 'github-app-id', // optional
    'private_key' => '-----BEGIN RSA PRIVATE KEY-----...', // optional
    'metadata' => [
        'tenant_id' => 1,
        'organization' => 'Acme Inc',
    ], // optional
]);
```

### Get App Information

```php
// Get all apps
$apps = GithubApp::getApps();

// Get only active apps
$activeApps = GithubApp::getApps(true);

// Get a specific app
$app = GithubApp::getApp(1);
```

### OAuth Authorization Flow

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

// Get the authorization URL
$url = GithubApp::getAuthorizationUrl(
    $appId,
    $state, // Optional csrf token
    ['repo', 'read:user'], // Optional scopes
    'https://your-app.com/callback' // Optional redirect URL
);

// Redirect user to GitHub
return redirect()->away($url);

// Handle the callback (in your callback route)
$installation = GithubApp::handleCallback(
    $request->code,
    $appId,
    auth()->id(),
    ['tenant_id' => 1] // Optional metadata
);
```

### Check if an App is Installed

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

if (GithubApp::isInstalled($appId, $userId)) {
    // App is installed
}
```

### Get User Installations

```php
// Get all installations for a user
$installations = GithubApp::getUserInstallations($userId);

// Get installations for a specific app
$installations = GithubApp::getUserInstallations($userId, $appId);

// Get installations with specific metadata
$installations = GithubApp::getInstallationsByMetadata([
    'tenant_id' => 1,
    'environment' => 'production',
]);
```

### Webhooks

```php
// In your EventServiceProvider
protected $listen = [
    'Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived' => [
        'App\Listeners\HandleGitHubWebhook',
    ],
];
```

```php
// App\Listeners\HandleGitHubWebhook
public function handle(GitHubWebhookReceived $event)
{
    $app = $event->app; // The GitHub App
    $eventName = $event->event; // 'push', 'pull_request', etc.
    $payload = $event->payload; // The webhook payload

    // Handle different events
    if ($eventName === 'push') {
        // Handle push event
    }
}
```

## Configuration

The configuration file `config/github-app.php` allows you to customize the package behavior:

```php
return [
    // Table names for database storage
    'table_names' => [
        'apps' => 'github_apps',
        'installations' => 'github_installs',
    ],

    // Route configuration
    'routes' => [
        'enabled' => true,
        'prefix' => 'github',
        'middleware' => ['web', 'auth'],
        'name' => 'github-app.',
    ],

    // OAuth settings
    'oauth' => [
        'scopes' => ['repo', 'read:user'],
        'authorize_url' => 'https://github.com/login/oauth/authorize',
        'token_url' => 'https://github.com/login/oauth/access_token',
    ],

    // Cache settings
    'cache' => [
        'enabled' => true,
        'ttl' => 3600, // 1 hour
    ],
];
```

## Handling Webhook Events

Your GitHub app can receive webhook events from GitHub. Here's how to handle them:

1. Set up your GitHub App in the GitHub Developer settings with the webhook URL:

    ```
    https://your-app.com/github/webhook/{appId}
    ```

2. Set the webhook secret in your GitHub App settings and in your app registration.

3. Register a listener for the webhook events:

```php
// In app/Providers/EventServiceProvider.php
protected $listen = [
    \Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived::class => [
        \App\Listeners\GitHubWebhookListener::class,
    ],
];
```

4. Create your listener:

```php
namespace App\Listeners;

use Perspikapps\LaravelGithubApp\Events\GitHubWebhookReceived;

class GitHubWebhookListener
{
    public function handle(GitHubWebhookReceived $event)
    {
        $eventType = $event->event;
        $payload = $event->payload;
        $appId = $event->app->id;

        switch ($eventType) {
            case 'push':
                // Handle push event
                $repository = $payload['repository']['full_name'];
                $branch = explode('/', $payload['ref'])[2];
                // Process the push
                break;

            case 'pull_request':
                // Handle pull request event
                $action = $payload['action']; // opened, closed, reopened, etc.
                $prNumber = $payload['number'];
                // Process the pull request
                break;
        }
    }
}
```

## Security

All sensitive data (client secrets, private keys, tokens) are automatically encrypted in the database.

## Documentation

For full documentation, advanced examples and best practices, see the [documentation](./docs/README.md).

## Contributing

Please see [CONTRIBUTING.md](CONTRIBUTING.md) for details.

## Security Vulnerabilities

If you discover a security vulnerability, please send an e-mail to <security@perspikapps.com>.

## Credits

- [PerspiKapps](https://github.com/perspikapps)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
