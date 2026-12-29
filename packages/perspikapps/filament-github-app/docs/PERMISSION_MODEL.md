<!-- @format -->

# GitHub App Permission Model

This document outlines the refined permission model for GitHub App management within FleksKit.

## Permission Matrix

| Resource               | Admin             | User          | Notes                                        |
| ---------------------- | ----------------- | ------------- | -------------------------------------------- |
| **GitHub App**         | RW (no authorize) | -             | Admins manage apps but cannot authorize them |
| **GitHub App Install** | R + Delete        | RW (own only) | Admins can view/delete but not edit          |
| **Who can use an app** | RW                | -             | Every team by default; admins can limit it   |

## Security Principles

### 1. Separation of Management and Usage

- **Admins manage** GitHub Apps (create, configure, delete) but cannot authorize them
- **Users authorize** GitHub Apps through visibility-controlled flows
- This prevents admins from inadvertently creating unauthorized installations

### 2. Authorization Flow Control

- GitHub App installations are created **only** through the OAuth authorization flow
- An app is open to every team, unless an admin limits it to chosen teams on the app's page. Users of other teams cannot authorize it
- Manual installation creation is disabled to ensure proper authorization tracking

### 3. Admin Oversight

- Admins can view all installations across tenants for monitoring
- Admins can delete problematic installations for security
- Admins cannot edit installations to maintain integrity of authorized data

## Workflow

### For Administrators

1. **Create/Configure GitHub Apps** in the admin panel
2. **Limit an app to chosen teams** if it must not be open to all
3. **Monitor Installations** across all tenants
4. **Remove Installations** if needed for security

### For Users

1. **View Available Apps** for their team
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

## Migration Impact

Applications using this package should update their workflows to:

1. **Remove admin authorization flows** - use visibility-controlled user flows instead
2. **Check who can use** each existing app
3. **Update user interfaces** to reflect the new permission model

## Benefits

- **Enhanced Security**: Clear separation between admin management and user authorization
- **Better Audit Trail**: All installations created through proper OAuth flow
- **Flexible Control**: An app can be limited to chosen teams
- **Compliance**: Reduced risk of unauthorized app installations
