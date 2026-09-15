<!-- @format -->

# GitHub App Setup Guide

This guide will help you set up GitHub App integration using the Laravel GitHub App package.

## Overview

The Laravel GitHub App package provides:

- GitHub App authentication and installation management
- Multi-tenant support with configurable tenant models
- OAuth flow handling
- Webhook event processing
- Policy-based authorization

## Prerequisites

- Laravel application with Filament panel(s)
- GitHub account with access to create GitHub Apps
- Multi-tenant setup (optional, but recommended for full functionality)

## Step 1: Create a GitHub App

### Option A — Automatic (recommended)

From the Filament admin panel, go to **GitHub Integration → Applications** and click
**Create GitHub App**. This uses [GitHub's manifest flow](https://docs.github.com/en/apps/sharing-github-apps/registering-a-github-app-from-a-manifest):
you provide only a name, GitHub is opened in the same tab with the app's permissions,
events, webhook URL and callback URLs pre-filled from `config('github-app.manifest')`,
and once you confirm creation on github.com you're redirected back with a fully
populated `GithubApp` record — App ID, Client ID/Secret, Webhook Secret and private
key are all stored automatically, no copy/paste required.

Adjust the requested permissions/events before creating an app by editing the
`manifest.default_permissions` / `manifest.default_events` keys in
`config/github-app.php`.

### Option B — Manual

1. Go to [GitHub Developer Settings](https://github.com/settings/developers)
2. Click "New GitHub App"
3. Fill in the required fields:

    - **GitHub App name**: Your app name (e.g., "MyApp GitHub Integration")
    - **Homepage URL**: Your application URL
    - **Webhook URL**: `https://your-domain.com/github/webhook/{app_id}`
    - **Webhook secret**: Generate a secure random string

4. Set permissions based on your needs:

    ```json
    {
        "contents": "read",
        "metadata": "read",
        "issues": "write",
        "pull_requests": "write"
    }
    ```

5. Subscribe to events:

    - `push`
    - `pull_request`
    - `issues`
    - `installation`
    - `installation_repositories`

6. Save the following credentials from your GitHub App's settings page:
    - **App ID** (numeric, e.g. `12345`) — used for JWT-based installation authentication, stored in `app_id`
    - **Client ID** (string, e.g. `Iv1.xxxxxxxxxxxx`) — used for OAuth user authorization, stored in `client_id`
    - **Client Secret** — generated on the settings page, stored in `client_secret`
    - **Webhook Secret** — the secret you set, stored in `webhook_secret`
    - **Private Key** — downloaded as a `.pem` file, stored in `private_key`

> **Important:** The **OAuth Client ID** (e.g. `Iv1.xxxx`) is different from the numeric **App ID**.
> The OAuth flow requires the `client_id` (OAuth Client ID). Using the numeric App ID here will result in a 404 from GitHub.

## Step 2: Configure Environment Variables

Add these variables to your `.env` file:

```env
# GitHub App Configuration
GITHUB_APP_ID=your_numeric_github_app_id     # e.g. 12345
GITHUB_CLIENT_ID=your_github_oauth_client_id  # e.g. Iv1.xxxxxxxxxxxx
GITHUB_CLIENT_SECRET=your_github_client_secret
GITHUB_APP_WEBHOOK_SECRET=your_webhook_secret
GITHUB_APP_PRIVATE_KEY="-----BEGIN RSA PRIVATE KEY-----
your_private_key_content_here
-----END RSA PRIVATE KEY-----"
```

## Step 3: Update Configuration

Publish and configure the package config:

```bash
php artisan vendor:publish --tag=github-app-config
```

Edit `config/github-app.php`:

```php
return [
    'app' => [
        'myapp' => [
            'name' => 'My GitHub App',
            'webhook_secret' => env('GITHUB_APP_WEBHOOK_SECRET'),
            'permissions' => [
                'contents' => 'read',
                'issues' => 'write',
                'pull_requests' => 'write',
            ],
            'events' => [
                'push',
                'pull_request',
                'issues',
            ],
        ],
    ],

    'tenant_model' => App\Models\Team::class, // Your tenant model

    // ... other configuration
];
```

## Step 4: Run Setup Command

Execute the setup command to create the GitHub App record and configure visibility:

```bash
# Full setup
php artisan github-app:setup --module=YourModule

# Setup for specific module only
php artisan github-app:setup --module=SynoPkgHub

# Update visibility rules only
php artisan github-app:setup --visibility-only --module=YourModule

# Force re-setup
php artisan github-app:setup --force --module=YourModule
```

## Step 5: Integrate with Filament

### For Admin Panel (Global Management)

The admin panel will automatically show GitHub App management resources when using the Filament GitHub App plugin.

### For Tenant Panel (Installation Management)

Tenant panels will show GitHub App installation resources, filtered by tenant and module visibility.

## Configuration Options

### Tenant Model

Configure your tenant model in `config/filament-github-app.php`:

```php
'tenant_model' => App\Models\Team::class,
```

### Panel Resources

Configure which resources appear in which panels:

```php
'panels' => [
    'admin' => [
        'enabled' => true,
        'resources' => [
            'github_app' => true,
            'github_app_install' => true,
        ],
    ],
    'app' => [
        'enabled' => true,
        'resources' => [
            'github_app' => false, // Only installs for tenant panels
            'github_app_install' => true,
        ],
    ],
],
```

### Navigation

Customize navigation groups and sorting:

```php
'resources' => [
    'github_app' => [
        'navigation_group' => 'GitHub Integration',
        'navigation_sort' => 10,
    ],
    'github_app_install' => [
        'navigation_group' => 'GitHub Integration',
        'navigation_sort' => 20,
    ],
],
```

## Security & Authorization

The package includes comprehensive authorization policies:

- **Global Admins**: Can manage all GitHub Apps and installations
- **Tenant Owners**: Can manage installations within their tenant
- **Regular Users**: Can view installations within their tenant (based on configuration)

### Configuring Admin Detection

Update the `isGlobalAdmin` logic in your User model or configure it via the config:

```php
'auth_provider_model' => [
    'fqcn' => App\Models\User::class,
],
```

## Webhook Handling

The package automatically handles GitHub webhooks. Ensure your webhook URL is configured correctly:

```
https://your-domain.com/github/webhook/{app_id}
```

## Troubleshooting

### Common Issues

1. **App not found error**: Run `php artisan github-app:setup` first
2. **Permission denied**: Check that your user has the correct roles/permissions
3. **Webhook failures**: Verify webhook URL and secret are correct
4. **Tenant visibility issues**: Run `php artisan github-app:setup --visibility-only --module=YourModule`

### Debugging

Enable debug logging in your `.env`:

```env
LOG_LEVEL=debug
```

Check logs for GitHub App related events and errors.

## Advanced Usage

### Custom Policies

You can extend or override the default policies by creating your own policy classes and registering them in your AuthServiceProvider.

### Event Handling

The package dispatches events for various GitHub activities. You can listen to these events to implement custom logic.

### API Usage

Use the GitHub App facade to interact with the GitHub API:

```php
use Perspikapps\LaravelGithubApp\Facades\GithubApp;

// Get installation token
$token = GithubApp::getInstallationToken($installationId);

// Make API calls
$response = GithubApp::api($installation)->get('/repos/owner/repo');
```

## Support

For issues and questions:

1. Check the [GitHub repository](https://github.com/perspikapps/laravel-github-app)
2. Review the package documentation
3. Create an issue if you find a bug or need a feature
