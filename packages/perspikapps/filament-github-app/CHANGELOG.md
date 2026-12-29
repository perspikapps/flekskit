<!-- @format -->

# Changelog

All notable changes to the Filament GitHub App package will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- A GitHub App is open to every team by default. The app's page has the setting to limit it to chosen teams.
- The Connections page uses Filament's own buttons and links, large enough to tap, and says what to do when no app is open to the team.

### Removed

- The separate "Tenant Visibility" screen (`GithubAppVisibilityResource`) and the "Save & Create Visibility" button.

## [1.0.0] - 2025-07-07

### Added

- Initial release of the Filament GitHub App package
- Admin panel resources for GitHub Apps and GitHub App installations
- Tenant panel resources for GitHub App installations with visibility filtering
- **GithubVisibility** pivot model for controlling app access per tenant/module
- Automatic service provider registration and resource discovery
- Support for both global admin and tenant-scoped panels
- Three-tier permission system (Global Admin → Tenant Owner → User)
- Comprehensive access control and security measures
- Multi-tenant architecture with proper tenant isolation
- Module-based app visibility control
- Database migrations for all required tables
- Policy classes for fine-grained authorization
- Documentation and usage examples

### Changed

- Refactored GitHub App resources from SynoPkgHub module into dedicated package
- **Breaking**: Updated architecture to make GithubApp tenant-agnostic and use visibility system instead
- Enhanced resource organization and maintainability
- Updated permission model to use tenant ownership instead of role-based admin checks
- Improved separation of concerns between global and tenant functionality

### Security

- Implemented comprehensive policy-based authorization
- Added proper tenant isolation for all installations
- Enforced module-based visibility controls
- Added global admin vs tenant owner permission separation

### Migration Notes

- This package replaces the GitHub App resources previously located in the SynoPkgHub module
- **Database changes required**: New `github_app_visibilities` table and `tenant_id` column in installs
- **Policy updates**: Authorization now based on tenant ownership and global admin status
- **Visibility system**: Apps must be explicitly made visible to tenants via GithubAppVisibility records
- Existing installations will need tenant_id populated during migration
- No breaking changes to the underlying GitHub App integration API
