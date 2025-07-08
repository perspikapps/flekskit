<!-- @format -->

# SynoPkgHub

This module handles the import and management of Synology packages from GitHub repositories with integrated GitHub App support.

## Features

- **GitHub App Integration**: Seamless GitHub repository access via OAuth Apps
- **Multi-Tenant Architecture**: Proper tenant isolation and visibility controls
- **Package Management**: Import and manage Synology packages from GitHub
- **Repository Scanning**: Automatic discovery of package definitions
- **Tenant-Scoped Access**: GitHub App installations are properly scoped to tenants

## GitHub Integration

This module uses the `perspikapps/filament-github-app` package for GitHub App management. GitHub Apps must be made visible to tenants through the `GithubAppVisibility` system.

### Setting Up GitHub Apps

1. Global administrators create GitHub Apps in the admin panel
2. Configure app visibility for the SynoPkgHub module per tenant
3. Tenant owners can then install available apps for their repositories

### Usage

See [GitHub Integration Migration Guide](./docs/GITHUB_INTEGRATION_MIGRATION.md) for detailed information about the GitHub App integration architecture.

## Installation & Setup

### 1. Install Dependencies

The required packages are already declared in `composer.json`:

- `perspikapps/filament-github-app` - Filament resources for GitHub App management
- `perspikapps/laravel-github-app` - Core GitHub App functionality

### 2. Configure Environment Variables

Add these to your `.env` file:

```env
GITHUB_APP_NAME=SynoPkgHub
GITHUB_APP_ID=your_github_app_id
GITHUB_CLIENT_ID=your_github_client_id
GITHUB_CLIENT_SECRET=your_github_client_secret
GITHUB_APP_WEBHOOK_SECRET=your_webhook_secret
GITHUB_APP_PRIVATE_KEY="-----BEGIN RSA PRIVATE KEY-----..."
```

### 3. Run Database Seeders

```bash
# Seed the GitHub App and configure visibility
php artisan db:seed --class="Modules\\SynoPkgHub\\Database\\Seeders\\SynoPkgHubDatabaseSeeder"
```

### 4. Verify Installation

- Check the admin panel for the GitHub App configuration
- Verify that visibility rules are created for tenants
- Test installation in a tenant panel using the SynoPkgHub cluster

For detailed setup instructions, see [GitHub App Setup Guide](./docs/GITHUB_APP_SETUP.md).

## License

This module is proprietary and part of the FleksKit ecosystem.
