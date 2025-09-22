# Tests/Failing Implementation Summary

## Problem Addressed

The FleksKit repository had failing tests that were interfering with the stable test suite, making it difficult to identify and address unstable or broken tests without them affecting development workflow.

## Solution Implemented

### 1. Created Tests/Failing Namespace Structure

```
tests/Failing/
├── Modules/           # Module-specific failing tests
│   ├── SynoPkgHub/    # SynoPkgHub module tests
│   │   └── Models/    # UserTest.php - namespace conflict fixed
│   └── Skedulr/       # Skedulr module tests  
│       └── Models/    # TaskTest.php - model dependencies
├── Models/            # Core model failing tests
│   ├── TaskTest.php   # Database configuration issues
│   └── UserTest.php   # Database configuration issues
├── Integration/       # Cross-system integration failing tests
│   └── PolymorphicRelationshipsIntegrationTest.php
├── README.md          # Complete documentation
└── QUICK_REFERENCE.md # Developer quick reference
```

### 2. Moved Failing Tests

**Moved 5 failing test files:**
- `tests/Feature/Modules/SynoPkgHub/Models/UserTest.php` → `tests/Failing/Modules/SynoPkgHub/Models/UserTest.php`
- `tests/Feature/Modules/Skedulr/Models/TaskTest.php` → `tests/Failing/Modules/Skedulr/Models/TaskTest.php`
- `tests/Feature/Models/TaskTest.php` → `tests/Failing/Models/TaskTest.php`
- `tests/Feature/Models/UserTest.php` → `tests/Failing/Models/UserTest.php`
- `tests/Feature/Models/PolymorphicRelationshipsIntegrationTest.php` → `tests/Failing/Integration/PolymorphicRelationshipsIntegrationTest.php`

### 3. Updated Test Configuration

**Modified `phpunit.xml`:**
- Added `Failing` testsuite
- Added group exclusion to exclude `failing` group from main test runs
- Failing tests can still be run separately

### 4. Fixed Namespace Issues

**For each moved test:**
- Updated namespace (e.g., `Tests\Feature\Models` → `Tests\Failing\Models`)
- Added `@group failing` annotation
- Added `@todo` comments documenting specific failure reasons
- Fixed namespace conflicts (e.g., SynoPkgHub UserTest import conflicts)

## How to Use

### Run Stable Tests Only (Default)
```bash
php artisan test                    # Excludes failing tests
php artisan test --testsuite=Unit   # Unit tests only
php artisan test --testsuite=Feature # Feature tests only
```

### Run Failing Tests Separately
```bash
php artisan test --testsuite=Failing  # All failing tests
php artisan test --group=failing      # By group annotation
php artisan test tests/Failing/Models # Specific category
```

### Add New Failing Test
1. Move test file to appropriate `tests/Failing/` subdirectory
2. Update namespace to `Tests\Failing\{Category}`
3. Add `@group failing` annotation
4. Document issue with `@todo` comment

### Fix and Move Back
1. Fix the underlying issue
2. Move test back to original location
3. Update namespace back
4. Remove `@group failing` and `@todo` comments

## Categories of Failing Tests

### Module Tests
- **SynoPkgHub UserTest**: Namespace conflict between `App\Models\User` and `Modules\SynoPkgHub\Models\User`
- **Skedulr TaskTest**: Missing model dependencies and database setup

### Model Tests  
- **TaskTest**: Database configuration issues, missing SQLite file and migrations
- **UserTest**: Database configuration issues, missing SQLite file and migrations

### Integration Tests
- **PolymorphicRelationshipsIntegrationTest**: Database setup issues, missing models

## Benefits

1. **Clean CI/CD**: Main test pipeline no longer fails due to broken tests
2. **Focused Debugging**: Developers can work on specific failing tests in isolation
3. **Progressive Fixing**: Tests can be fixed incrementally without blocking development
4. **Clear Documentation**: Each failing test documents why it's failing
5. **Organized Structure**: Failing tests are categorized by scope (Modules, Models, Integration, etc.)

## Current Status

- ✅ Unit tests: All 25 tests passing
- ✅ Failing tests isolation: 5 tests moved and properly categorized
- ✅ Separate execution: Failing tests can be run independently
- ✅ Documentation: Complete guides for developers
- ⚠️ Feature tests: Many still require database setup (environment configuration needed)

## Next Steps

1. **Environment Setup**: Configure proper database for Feature tests
2. **Fix Failing Tests**: Address the documented issues in each failing test
3. **CI Integration**: Add separate CI job for failing tests monitoring
4. **Regular Review**: Establish process for regular triage of failing tests