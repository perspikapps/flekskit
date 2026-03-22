<!-- @format -->

# SynoPkgHub GitHub App Configuration

This guide covers the SynoPkgHub-specific GitHub App setup. For comprehensive GitHub App integration documentation, see the [Laravel GitHub App package documentation](../../../packages/perspikapps/laravel-github-app/docs/SETUP.md).

## Quick Setup

1. **Set Environment Variables** (add to `.env`):

```env
# GitHub App Configuration for SynoPkgHub
GITHUB_APP_ID=your_github_app_id
GITHUB_CLIENT_ID=your_github_client_id
GITHUB_CLIENT_SECRET=your_github_client_secret
GITHUB_APP_WEBHOOK_SECRET=your_webhook_secret
GITHUB_APP_PRIVATE_KEY="-----BEGIN RSA PRIVATE KEY-----
your_private_key_content_here
-----END RSA PRIVATE KEY-----"
```

2. **Run GitHub App Create Command**:

```bash
php artisan github-app:create-app --name="SynoPkgHub GitHub App" --module=SynoPkgHub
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
    'app_id' => env('GITHUB_APP_ID'),
    'client_id' => env('GITHUB_CLIENT_ID'),
    'client_secret' => env('GITHUB_CLIENT_SECRET'),
    'webhook_secret' => env('GITHUB_APP_WEBHOOK_SECRET'),
    'private_key' => env('GITHUB_APP_PRIVATE_KEY'),
],
```

## Commands

- `php artisan github-app:create-app --name="SynoPkgHub GitHub App" --module=SynoPkgHub` - Create or update app for SynoPkgHub
- `php artisan github-app:create-app --name="SynoPkgHub GitHub App" --module=SynoPkgHub --force` - Force update existing app
- `php artisan github-app:enable-app --module=SynoPkgHub --client-id=your-client-id --tenants=TenantName` - Enable visibility for tenant(s)

## Verification

After setup, verify:

1. **Admin Panel**: GitHub Apps appear in the admin panel
2. **Tenant Panel**: SynoPkgHub cluster shows GitHub App installations
3. **Visibility**: App is visible to tenants for SynoPkgHub module

## For Complete Documentation

See the comprehensive setup guide in the Laravel GitHub App package:

- [Setup Guide](../../../packages/perspikapps/laravel-github-app/docs/SETUP.md)
- [Quick Reference](../../../packages/perspikapps/filament-github-app/docs/QUICK_REFERENCE.md)
