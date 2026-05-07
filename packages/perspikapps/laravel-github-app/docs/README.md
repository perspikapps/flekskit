<!-- @format -->

# Laravel GitHub App Documentation

## Introduction

The Laravel GitHub App package provides an easy way to register and manage GitHub Apps in your Laravel application.
This package allows you to handle multiple GitHub applications, store their credentials securely, and manage user installs.

## Table of Contents

- [Installation](#installation)
- [Configuration](#configuration)
- [Models](#models)
- [Actions](#actions)
- [Facade](#facade)
- [Controller](#controller)

## Installation

### Requirements

- PHP 8.1+
- Laravel 10.x or 11.x

### Installation Steps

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

## Configuration

The published configuration file (`config/github-app.php`) contains the following options:

### Table Names

```php
'table_names' => [
    'apps' => 'github_apps',
    'installs' => 'github_installs',
]
```

These are the database table names used by the package.

### Routes

```php
'routes' => [
    'enabled' => true,
    'prefix' => 'github',
    'middleware' => ['web', 'auth'],
    'name' => 'github-app.',
]
```

These settings control how the package routes are registered. You can disable the routes if you want to define them yourself.

### OAuth

```php
'oauth' => [
    'scopes' => ['repo', 'read:user'],
    'authorize_url' => 'https://github.com/login/oauth/authorize',
    'token_url' => 'https://github.com/login/oauth/access_token',
]
```

These settings configure the default OAuth settings for GitHub.

### Cache

```php
'cache' => [
    'enabled' => true,
    'ttl' => 3600, // 1 hour
]
```

These settings control the caching of GitHub API responses.

## Models

### GithubApp

The `GithubApp` model represents a GitHub application registration with client ID and secret.

Properties:

- `name`: The name of the GitHub App
- `app_id`: The numeric GitHub App ID (e.g. `12345`) assigned by GitHub — used for JWT-based installation authentication
- `client_id`: The OAuth Client ID (e.g. `Iv1.xxxxxxxxxxxx`) — used for OAuth user authorization flows
- `client_secret`: The encrypted OAuth client secret of the GitHub App
- `webhook_secret`: The encrypted webhook secret of the GitHub App
- `private_key`: The encrypted private key of the GitHub App (PEM format)
- `metadata`: JSON field for storing additional metadata
- `is_active`: Boolean indicating if the app is active

> **Note:** The `app_id` (numeric) and `client_id` (string, e.g. `Iv1.xxxx`) are two separate identifiers
> provided by GitHub when you register an app. The OAuth authorization flow requires the `client_id`.
> Using the numeric `app_id` in OAuth will result in a 404 error from GitHub.

### GithubAppInstallation

The `GithubAppInstallation` model represents an installation of a GitHub App for a specific user or organization.

Properties:

- `github_app_id`: Foreign key to the GitHub App
- `user_id`: Foreign key to the user who authorized the app
- `installation_id`: The GitHub installation ID
- `access_token`: The encrypted access token
- `refresh_token`: The encrypted refresh token
- `token_expires_at`: When the token expires
- `target_type`: Type of the target (user or organization)
- `target_id`: GitHub ID of the target
- `metadata`: JSON field for storing additional metadata
- `status`: Status of the installation
- `installed_at`: When the app was installed
- `uninstalled_at`: When the app was uninstalled

## Actions

### RegisterApp

The `RegisterApp` action is used to register a new GitHub App. It validates the input data and creates a new `GithubApp` model.

```php
use Perspikapps\LaravelGithubApp\Actions\RegisterApp;

$app = RegisterApp::execute([
    'name' => 'My GitHub App',
    'client_id' => 'your-client-id',
    'client_secret' => 'your-client-secret',
    'webhook_secret' => 'your-webhook-secret',
    'metadata' => [
        'tenant_id' => 1
    ]
]);
```

### AuthorizeApp

The `AuthorizeApp` action handles the OAuth flow for a GitHub App. It can generate an authorization URL and handle the OAuth callback.

```php
use Perspikapps\LaravelGithubApp\Actions\AuthorizeApp;

// Get the authorization URL
$url = AuthorizeApp::getAuthorizationUrl($appId);

// Handle the callback
$installation = AuthorizeApp::handleCallback($code, $appId, $userId);

// Refresh an expired token
$installation = AuthorizeApp::refreshToken($installationId);
```

## Facade

The `GithubApp` facade provides a convenient way to access the GitHub App functionality.

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

// Get all GitHub Apps
$apps = GithubApp::getApps();

// Get a specific GitHub App
$app = GithubApp::getApp($appId);

// Get installations for a user
$installations = GithubApp::getUserInstallations($userId);

// Check if an app is installed for a user
$isInstalled = GithubApp::isInstalled($appId, $userId);

// Register a new GitHub App
$app = GithubApp::registerApp([
    'name' => 'My GitHub App',
    'client_id' => 'your-client-id',
    'client_secret' => 'your-client-secret',
]);

// Get the authorization URL
$url = GithubApp::getAuthorizationUrl($appId);

// Handle the OAuth callback
$installation = GithubApp::handleCallback($code, $appId, $userId);
```

## Controller

The `GithubAppController` provides endpoints for handling the OAuth flow.

- `GET /github/authorize/{appId}`: Redirects to GitHub for authorization
- `GET /github/callback`: Handles the callback from GitHub
