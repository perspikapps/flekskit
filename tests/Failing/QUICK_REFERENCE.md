# Managing Failing Tests in FleksKit

## Quick Reference

### Running Tests

```bash
# Run all stable tests (excludes failing tests)
php artisan test

# Run specific test suites
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature

# Run only failing tests
php artisan test --testsuite=Failing
php artisan test --group=failing

# Run specific failing test categories
php artisan test tests/Failing/Models
php artisan test tests/Failing/Modules/SynoPkgHub
php artisan test tests/Failing/Integration
```

### Adding a Failing Test

1. **Move the test file** to appropriate `tests/Failing/` subdirectory
2. **Update namespace** from `Tests\Feature\` to `Tests\Failing\Feature\` (or appropriate)
3. **Add @group failing** annotation to the class docblock
4. **Document the issue** with @todo comments

### Moving a Fixed Test Back

1. **Verify the test passes** when run individually
2. **Move back** to original location in `tests/Feature/` or `tests/Unit/`
3. **Update namespace** back to original
4. **Remove @group failing** and @todo comments
5. **Run full test suite** to verify no regressions

## Directory Structure

```
tests/Failing/
├── Modules/         # Module-specific failing tests
│   ├── SynoPkgHub/  # SynoPkgHub module tests
│   └── Skedulr/     # Skedulr module tests
├── Models/          # Core model failing tests
├── Feature/         # Feature integration failing tests
├── Integration/     # Cross-system integration failing tests
└── Config/          # Configuration-related failing tests
```

## Current Failing Tests

### Module Tests
- `tests/Failing/Modules/SynoPkgHub/Models/UserTest.php` - Namespace conflict, missing factories
- `tests/Failing/Modules/Skedulr/Models/TaskTest.php` - Missing model dependencies, database issues

### Model Tests  
- `tests/Failing/Models/TaskTest.php` - Database configuration issues, missing migrations
- `tests/Failing/Models/UserTest.php` - Database configuration issues, missing migrations

### Integration Tests
- `tests/Failing/Integration/PolymorphicRelationshipsIntegrationTest.php` - Database setup, missing models

## Common Issues

### Database Problems
Most current failures are due to:
- Missing SQLite database file
- Missing migrations
- Database seeding issues
- Missing model factories

### Module Issues
- Module dependencies not loaded
- Namespace conflicts
- Missing configuration

### Environment Issues
- Missing environment variables
- Application key configuration
- Cache configuration

## CI/CD Integration

The main test pipeline excludes failing tests by default:

```yaml
# Main tests (stable)
test:
  script: php artisan test --exclude-group=failing

# Failing tests tracking (allowed to fail)
test-failing:
  script: php artisan test --testsuite=Failing
  allow_failure: true
```