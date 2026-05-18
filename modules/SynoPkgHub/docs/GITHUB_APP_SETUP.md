<!-- @format -->

# SynoPkgHub GitHub App Configuration

This guide covers the SynoPkgHub-specific GitHub App setup. For comprehensive GitHub App integration documentation, see the [Laravel GitHub App package documentation](../../../packages/perspikapps/laravel-github-app/docs/SETUP.md).

## Quick Setup

1. **Set Environment Variables** (add to `.env`):

```env
# GitHub App Configuration for SynoPkgHub
SYNOPKGHUB_APP_ID=your_github_app_id
SYNOPKGHUB_APP_CLIENT_ID=your_github_app_client_id
SYNOPKGHUB_APP_CLIENT_SECRET=your_github_app_client_secret
SYNOPKGHUB_APP_ENABLED_DOMAIN=app.example.com
SYNOPKGHUB_APP_WEBHOOK_SECRET=your_github_app_webhook_secret
SYNOPKGHUB_APP_PRIVATE_KEY="-----BEGIN RSA PRIVATE KEY-----
your_private_key_content_here
-----END RSA PRIVATE KEY-----"
```

2. **Run GitHub App Create Command**:

```bash
php artisan synopkghub:install --enabled-domain=app.example.com
```

## SynoPkgHub-Specific Configuration

The SynoPkgHub module uses the GitHub App integration for:

- Synology package repository management
- Automated package building and deployment
- Release management and versioning
- Repository synchronization

### Module Configuration

Update `config/synopkghub.php` if needed:

```php
'github-app' => [
    'app_id' => env('SYNOPKGHUB_APP_ID'),
    'client_id' => env('SYNOPKGHUB_APP_CLIENT_ID'),
    'client_secret' => env('SYNOPKGHUB_APP_CLIENT_SECRET'),
    'enabled_domain' => env('SYNOPKGHUB_APP_ENABLED_DOMAIN'),
    'webhook_secret' => env('SYNOPKGHUB_APP_WEBHOOK_SECRET'),
    'private_key' => env('SYNOPKGHUB_APP_PRIVATE_KEY'),
],
```

## Commands

- `php artisan synopkghub:install --enabled-domain=app.example.com` - Create or update app for the domain
- `php artisan synopkghub:install --enabled-domain=app.example.com --force` - Force update existing app

## Verification

After setup, verify:

1. **Admin Panel**: GitHub Apps appear in the admin panel
2. **Tenant Panel**: SynoPkgHub cluster shows GitHub App installations
3. **Visibility**: App is visible only when current domain matches configured `enabled_domain`

## For Complete Documentation

See the comprehensive setup guide in the Laravel GitHub App package:

- [Setup Guide](../../../packages/perspikapps/laravel-github-app/docs/SETUP.md)
- [Quick Reference](../../../packages/perspikapps/filament-github-app/docs/QUICK_REFERENCE.md)
