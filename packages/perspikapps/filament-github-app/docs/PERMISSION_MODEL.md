<!-- @format -->

# GitHub App Permission Model

This document outlines the refined permission model for GitHub App management within FleksKit.

## Permission Matrix

| Resource                  | Admin             | User          | Notes                                        |
| ------------------------- | ----------------- | ------------- | -------------------------------------------- |
| **GitHub App**            | RW (no authorize) | -             | Admins manage apps but cannot authorize them |
| **GitHub App Install**    | R + Delete        | RW (own only) | Admins can view/delete but not edit          |
| **GitHub App Visibility** | RW                | -             | Only admins can configure module visibility  |

## Security Principles

### 1. Separation of Management and Usage

- **Admins manage** GitHub Apps (create, configure, delete) but cannot authorize them
- **Users authorize** GitHub Apps through visibility-controlled flows
- This prevents admins from inadvertently creating unauthorized installations

### 2. Authorization Flow Control

- GitHub App installations are created **only** through the OAuth authorization flow
- Apps must be made visible to tenants via `GithubAppVisibility` before users can authorize them
- Manual installation creation is disabled to ensure proper authorization tracking

### 3. Admin Oversight

- Admins can view all installations across tenants for monitoring
- Admins can delete problematic installations for security
- Admins cannot edit installations to maintain integrity of authorized data

## Workflow

### For Administrators

1. **Create/Configure GitHub Apps** in the admin panel
2. **Set Visibility Rules** to make apps available to specific tenants for specific modules
3. **Monitor Installations** across all tenants
4. **Remove Installations** if needed for security

### For Users

1. **View Available Apps** based on visibility rules for their tenant/module
2. **Authorize Apps** through the OAuth flow
3. **Manage Their Installations** within their tenant context

## Implementation Details

### GitHub App Resource (`GithubAppResource`)

- Full CRUD for admins
- **Removed**: Authorize action (admins cannot authorize)
- **Added**: Clear separation between management and usage

### GitHub App Install Resource (`GithubAppInstallationResource`)

- **Admin Panel**: Read + Delete only
- **Tenant Panel**: Full access to own installations
- **Removed**: Manual creation/editing for admins

### GitHub App Visibility Resource (`GithubAppVisibilityResource`)

- **New Resource**: Controls which apps are visible to which tenants for specific modules
- **Admin Only**: Full CRUD operations (global management, not tenant-scoped)
- **Purpose**: Gate-keeping for app authorization - admins control per-tenant visibility globally

## Migration Impact

Applications using this package should update their workflows to:

1. **Remove admin authorization flows** - use visibility-controlled user flows instead
2. **Configure visibility rules** for existing apps
3. **Update user interfaces** to reflect the new permission model

## Benefits

- **Enhanced Security**: Clear separation between admin management and user authorization
- **Better Audit Trail**: All installations created through proper OAuth flow
- **Flexible Control**: Granular visibility control per tenant/module
- **Compliance**: Reduced risk of unauthorized app installations
