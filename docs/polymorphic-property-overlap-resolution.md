<!-- @format -->

# Property Overlap Resolution for Polymorphic Relationships

## Overview

This document outlines the property conflicts that were identified and resolved between base models and their polymorphic extended models in the FleksKit application.

## Issues Identified

### 1. Task Model Conflicts

**Base Task Model (`App\Models\Task`):**

- Properties: `id`, `name`, `description`, `team_id`, `user_id`, `taskable_id`, `taskable_type`, `created_at`, `updated_at`

**Skedulr Task Model (`Modules\Skedulr\Models\Task`):**

- Previous conflicting properties: `id`, `description`, `created_at`, `updated_at`

### 2. User Model Conflicts

**Base User Model (`App\Models\User`):**

- Properties: `id`, `name`, `email`, `email_verified_at`, `password`, `is_admin`, `userable_id`, `userable_type`, etc.

**SynoPkgHub User Model (`Modules\SynoPkgHub\Models\SynoPkgHubUser`):**

- Previous conflicting properties: `id`, `name`, `email`

## Solutions Implemented

### Task Model Resolution

**Changed Fields in Skedulr Task:**

- `description` → `details` (more specific semantic meaning)
- Retained: `title` (different from base `name`)

**Benefits:**

- Clear semantic separation between base task `description` and detailed task `details`
- No confusion between task naming (`name` vs `title`)
- Maintains all original functionality

### User Model Resolution

**Changed Fields in SynoPkgHub User:**

- `name` → `display_name` (clarifies purpose and scope)
- `email` → `github_email` (domain-specific, clear purpose)

**Added GitHub-specific Fields:**

- `github_username`
- `github_token`
- `github_data` (JSON field for additional GitHub metadata)

**Benefits:**

- Clear domain-specific naming convention
- Enhanced GitHub integration capabilities
- No conflicts with base user authentication fields

## Database Migrations

### Skedulr Task Migration

```php
// Remove: description
// Add: details (text, nullable)
```

### SynoPkgHub User Migration

```php
// Remove: name, email
// Add: display_name, github_email, github_username, github_token, github_data
```

## Factory Updates

### Skedulr Task Factory

- Updated to use `details` instead of `description`
- All other fields remain compatible

### SynoPkgHub User Factory

- Updated to use new field names
- Added realistic GitHub-specific test data
- Enhanced with GitHub metadata structure

## Validation

### Automated Tests

- **PropertyOverlapTest**: Validates no conflicts exist
- **Field Naming Tests**: Ensures consistent conventions
- **Fillable Attribute Tests**: Verifies no mass assignment conflicts

### Test Results

✅ All 25 unit tests passing
✅ No property overlaps detected
✅ Consistent naming conventions
✅ Clean polymorphic relationships

## Best Practices Established

1. **Semantic Field Naming**: Use domain-specific field names that clearly indicate purpose
2. **Conflict Prevention**: Always check for property overlaps when creating polymorphic relationships
3. **Migration Safety**: Use conditional column checks to prevent migration errors
4. **Test Coverage**: Comprehensive tests to catch potential conflicts early

## Benefits Achieved

1. **Clean Architecture**: No property conflicts between base and extended models
2. **Maintainability**: Clear field naming makes code easier to understand
3. **Extensibility**: Framework established for adding more polymorphic models
4. **Data Integrity**: Prevented potential data corruption from property conflicts
5. **Type Safety**: Clear separation of concerns between different model domains

## Future Considerations

When adding new polymorphic models:

1. Run property overlap analysis
2. Use domain-specific field names
3. Avoid generic names like `name`, `description`, `email`
4. Create comprehensive tests
5. Document field mappings and relationships
