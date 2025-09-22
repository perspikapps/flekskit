# Tests/Failing Documentation

## Overview

The `Tests/Failing` namespace contains tests that are currently failing or unstable. These tests have been moved here to prevent them from interfering with the stable test suite while still allowing them to be executed separately for debugging and fixing.

## Directory Structure

```
tests/Failing/
├── Modules/           # Module-specific failing tests
│   ├── SynoPkgHub/    # SynoPkgHub module tests
│   │   └── Models/    # Model tests for SynoPkgHub
│   └── Skedulr/       # Skedulr module tests
│       └── Models/    # Model tests for Skedulr
├── Models/            # Core model failing tests
├── Feature/           # Feature integration failing tests
├── Integration/       # Cross-system integration failing tests
└── Config/            # Configuration-related failing tests
```

## Purpose

Tests in this namespace serve several purposes:

1. **Isolation**: Keep failing tests separate from stable tests to prevent CI/CD pipeline failures
2. **Debugging**: Allow developers to focus on specific failing tests without noise from stable tests
3. **Progressive Fixing**: Enable incremental fixing of broken tests without blocking development
4. **Documentation**: Track which functionality needs attention

## Running Failing Tests

### Run All Failing Tests
```bash
php artisan test tests/Failing --testdox
```

### Run Specific Scope of Failing Tests
```bash
# Module-specific tests
php artisan test tests/Failing/Modules/SynoPkgHub --testdox
php artisan test tests/Failing/Modules/Skedulr --testdox

# Model tests
php artisan test tests/Failing/Models --testdox

# Feature tests
php artisan test tests/Failing/Feature --testdox
```

### Run by Group Tag
```bash
# Run all tests marked with @group failing
./vendor/bin/phpunit --group failing --testdox
```

## Adding New Failing Tests

When a test starts failing, follow this process:

### 1. Identify the Scope
Determine the appropriate subdirectory based on what the test covers:
- `Modules/{ModuleName}/` for module-specific tests
- `Models/` for core model tests  
- `Feature/` for feature integration tests
- `Integration/` for cross-system tests
- `Config/` for configuration tests

### 2. Move the Test File
```bash
# Move the failing test to appropriate failing directory
mv tests/Feature/SomeFailingTest.php tests/Failing/Feature/SomeFailingTest.php
```

### 3. Update the Namespace
```php
<?php

// Change from:
namespace Tests\Feature;

// To:
namespace Tests\Failing\Feature;

// Add the @group failing annotation
/**
 * @group failing
 */
class SomeFailingTest extends TestCase
{
    // test methods...
}
```

### 4. Document the Issue
Add a comment at the top of the test class explaining why it's failing:

```php
/**
 * Test for SomeFeature
 * 
 * @description Tests for some feature functionality
 * @group failing
 * @todo Fix database seeding issue causing test failures
 * @see https://github.com/perspikapps/flekskit/issues/XXX
 */
class SomeFailingTest extends TestCase
```

## Common Issues and Solutions

### Database-Related Failures
- Missing migrations
- Seeding issues  
- Model factory problems
- Foreign key constraints

### Module-Related Failures
- Module not enabled
- Missing module dependencies
- Namespace conflicts
- Configuration issues

### Environment-Related Failures
- Missing environment variables
- Configuration cache issues
- Missing application key
- Database connection problems

## Fixing and Moving Tests Back

When a failing test is fixed:

### 1. Verify the Fix
```bash
# Run the specific test to confirm it passes
php artisan test tests/Failing/Feature/SomeFixedTest.php
```

### 2. Move Back to Stable Tests
```bash
# Move back to the original location
mv tests/Failing/Feature/SomeFixedTest.php tests/Feature/SomeFixedTest.php
```

### 3. Update the Namespace
```php
<?php

// Change back from:
namespace Tests\Failing\Feature;

// To:
namespace Tests\Feature;

// Remove the @group failing annotation and @todo comments
```

### 4. Verify Integration
```bash
# Run full test suite to ensure no regressions
php artisan test
```

## Continuous Integration

The main CI pipeline excludes Tests/Failing by default but includes a separate job to track failing test status:

```yaml
# Main test job (excludes failing tests)
test:
  script:
    - php artisan test --exclude-group=failing

# Failing tests tracking job (allowed to fail)
test-failing:
  script:
    - php artisan test tests/Failing --testdox
  allow_failure: true
```

## Best Practices

1. **Regular Review**: Regularly review and triage failing tests
2. **Clear Documentation**: Always document why a test is failing
3. **Issue Tracking**: Link failing tests to GitHub issues when possible
4. **Incremental Fixes**: Fix tests incrementally rather than all at once
5. **Prevent Accumulation**: Don't let failing tests accumulate indefinitely

## Monitoring

Track the health of failing tests:

- Number of failing tests over time
- Age of failing tests
- Test failure categories
- Progress on fixing failing tests

This helps prioritize which failing tests to fix first and prevents the failing test suite from growing uncontrollably.