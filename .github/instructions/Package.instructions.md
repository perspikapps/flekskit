---
applyTo: 'Packages/**'
---

<!-- @format -->

# Package Development Guide for FleksKit

Comprehensive guide for AI coding agents to create or update Laravel packages in FleksKit.

## Architecture Overview

FleksKit packages are independent technical functionalities that provide:

- **Standalone technical features** that can be loaded and configured
- **Standardized interfaces** to communicate with other packages and modules
- **Dependencies only on other packages** (not modules)
- **Reusable components** across different modules and applications

## Package Structure

A FleksKit package follows this standardized structure:

```
packages/perspikapps/{PackageName}/
├── src/
│   ├── Commands/             # Artisan commands
│   ├── Contracts/           # Interfaces and contracts
│   ├── Facades/             # Package facades
│   ├── Http/                # Controllers, middleware, requests
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/              # Eloquent models (if needed)
│   ├── Services/            # Business logic services
│   ├── Support/             # Helper classes and utilities
│   ├── View/Components/     # Blade components
│   └── {PackageName}ServiceProvider.php (main)
├── config/
│   └── {package-name}.php   # Package configuration
├── database/
│   ├── migrations/          # Database migrations
│   ├── seeders/            # Database seeders
│   └── factories/          # Model factories
├── resources/
│   ├── views/              # Blade views and components
│   ├── lang/               # Translation files
│   ├── css/                # Package-specific styles
│   ├── js/                 # Package-specific JavaScript
│   └── assets/             # Static assets
├── routes/
│   ├── web.php             # Web routes (if needed)
│   ├── api.php             # API routes (if needed)
│   └── console.php         # Console routes (if needed)
├── tests/
│   ├── Feature/            # Feature tests
│   ├── Unit/               # Unit tests
│   └── Fixtures/           # Test fixtures colocated with tests
├── docs/                   # Package documentation
│   ├── README.md           # Index of all top-level concepts
│   ├── {Concept}.md        # One file per top-level concept
│   └── {Concept}/          # Sub-concept folder (same name as parent file)
│       ├── README.md       # Index of sub-concepts in this folder
│       └── {SubConcept}.md # One file per sub-concept
├── stubs/                  # Template files for publishing
├── composer.json           # Package dependencies
├── package.json            # NPM assets (if needed)
├── README.md               # Package overview
├── CHANGELOG.md            # Version history
├── LICENSE                 # License file
└── CONTRIBUTING.md         # Contribution guidelines
```

## Naming Conventions

### Packages

- **Package name**: kebab-case with 'k' letter (e.g., `klick-ui`, `klick-pages`, `laravel-github-app`)
- **Namespace**: `Packages\Perspikapps\{PackageName}\`
- **Composer name**: `perspikapps/{package-name}`
- **Naming requirement**: If not specified, create a compelling name containing the letter 'k' (following FleksKit branding pattern)

### Classes and Files

- **Main Service Provider**: `{PackageName}ServiceProvider`
- **Facades**: `{PackageName}` (e.g., `GithubApp`, `KlickUi`)
- **Services**: `{Service}Service` (e.g., `VisibilityManagerService`)
- **Commands**: `{Action}{Subject}Command` (e.g., `SetupGithubAppCommand`)

### Configuration

- **Config file**: `{package-name}.php` (kebab-case)
- **Config keys**: snake_case nested structure

## Main Service Provider

Each package must have a main service provider using Spatie Laravel Package Tools:

```php
<?php

namespace Packages\Perspikapps\{PackageName};

use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * {PackageName} Service Provider
 *
 * @description Service provider for {PackageName} package using Spatie's Laravel Package Tools.
 */
class {PackageName}ServiceProvider extends PackageServiceProvider
{
    public static string $name = '{package-name}';

    /**
     * Configure the package.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name(static::$name)
            ->hasConfigFile()
            ->hasViews()
            ->hasTranslations()
            ->discoversMigrations()
            ->runsMigrations()
            ->hasRoutes(['web', 'api'])
            ->hasCommands([
                Commands\{PackageName}Command::class,
            ])
            ->hasInstallCommand(function (InstallCommand $command) {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->copyAndRegisterServiceProviderInApp();
            });
    }

    /**
     * Register any package services.
     */
    public function packageRegistered(): void
    {
        // Register singletons and bindings
        $this->app->singleton('{PackageName}', function ($app) {
            return new {PackageName}($app);
        });

        // Register other services
        $this->app->singleton(Services\{Service}Service::class);
    }

    /**
     * Bootstrap any package services.
     */
    public function packageBooted(): void
    {
        // Boot logic after package is loaded
    }
}
```

## Configuration File

Package configuration follows Laravel conventions:

```php
<?php

return [
    /*
    |--------------------------------------------------------------------------
    | {PackageName} Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for the {PackageName} package.
    |
    */

    // Core settings
    'enabled' => env('{PACKAGE_NAME}_ENABLED', true),

    // Database table names
    'table_names' => [
        'main_table' => env('{PACKAGE_NAME}_TABLE', '{package_name}_items'),
    ],

    // Route configuration
    'routes' => [
        'enabled' => true,
        'prefix' => '{package-name}',
        'middleware' => ['web'],
        'name' => '{package-name}.',
    ],

    // Feature flags
    'features' => [
        'feature_one' => true,
        'feature_two' => false,
    ],

    // External service integration
    'services' => [
        'api_url' => env('{PACKAGE_NAME}_API_URL'),
        'api_key' => env('{PACKAGE_NAME}_API_KEY'),
    ],

    // UI/UX settings
    'ui' => [
        'theme' => 'default',
        'prefix' => '{package-name}',
    ],
];
```

## Facade Pattern

Create facades for easy access to package functionality:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * {PackageName} Facade
 *
 * @description Facade for easy access to {PackageName} functionality
 *
 * @method static mixed methodName()
 */
class {PackageName} extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return '{package-name}';
    }
}
```

## Service Classes

Business logic should be encapsulated in service classes:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\Services;

/**
 * {Service} Service
 *
 * @package Packages\Perspikapps\{PackageName}\Services
 * @description Service for handling {service functionality}
 */
class {Service}Service
{
    /**
     * Service configuration.
     *
     * @var array
     */
    protected array $config;

    /**
     * Create a new service instance.
     *
     * @param array $config Service configuration
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge(
            config('{package-name}', []),
            $config
        );
    }

    /**
     * Main service method.
     *
     * @param array $parameters Method parameters
     * @return mixed
     * @throws \Exception If operation fails
     */
    public function handle(array $parameters = []): mixed
    {
        // Service logic here
        return $result;
    }
}
```

## Blade Components

Create reusable Blade components with **responsive design built-in**:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\View\Components;

use Illuminate\View\Component;

/**
 * {Component} Component
 *
 * @package Packages\Perspikapps\{PackageName}\View\Components
 * @description Blade component for {component purpose}
 * @props string $title Component title
 * @props string $class Additional CSS classes
 * @props string $size Size variant (sm, md, lg) with responsive defaults
 * @used-by Resources, Pages, Modules
 */
class {Component} extends Component
{
    /**
     * Component title.
     *
     * @var string
     */
    public string $title;

    /**
     * Additional CSS classes.
     *
     * @var string
     */
    public string $class;

    /**
     * Size variant with responsive defaults.
     *
     * @var string
     */
    public string $size;

    /**
     * Create a new component instance.
     *
     * @param string $title Component title
     * @param string $class Additional CSS classes
     * @param string $size Size variant (sm, md, lg)
     */
    public function __construct(
        string $title = '',
        string $class = '',
        string $size = 'md'
    ) {
        $this->title = $title;
        $this->class = $class;
        $this->size = $size;
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return \Illuminate\View\View|\Closure|string
     */
    public function render()
    {
        return view('{package-name}::components.{component}');
    }
}
```

### Responsive Component Guidelines

**All UI components must be responsive** and follow these patterns:

- **Props for responsiveness**: Include `size` prop with responsive defaults (sm, md, lg)
- **Class merging**: Support custom responsive classes via `$class` prop
- **Mobile-first CSS**: Base styles for mobile, use breakpoint prefixes for larger screens
- **Flexible layouts**: Use flexbox/grid with responsive variants
- **Touch-friendly**: Ensure minimum 44x44px touch targets on mobile
- **Responsive typography**: Scale text sizes with viewport (e.g., `text-sm md:text-base lg:text-lg`)
- **Responsive spacing**: Adjust padding/margin per breakpoint
- **Example implementation**:

```blade
@props(['size' => 'md', 'class' => ''])

@php
    $sizeClasses = [
        'sm' => 'p-2 md:p-3 text-sm md:text-base',
        'md' => 'p-4 md:p-6 text-base md:text-lg',
        'lg' => 'p-6 md:p-8 text-lg md:text-xl',
    ];
@endphp

<div {{ $attributes->merge(['class' => "{$sizeClasses[$size]} w-full {$class}"]) }}>
    {{ $slot }}
</div>
```

## Commands

Artisan commands for package management:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\Commands;

use Illuminate\Console\Command;

/**
 * {PackageName} Command
 *
 * @package Packages\Perspikapps\{PackageName}\Commands
 * @description Command for {command purpose}
 */
class {PackageName}Command extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = '{package-name}:{action} {--option= : Option description}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle(): int
    {
        $this->info('Starting {package-name} {action}...');

        try {
            // Command logic here

            $this->info('Command completed successfully!');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error("Error: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
```

## Models (if needed)

If the package needs database models:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * {ModelName} Model
 *
 * @package Packages\Perspikapps\{PackageName}\Models
 * @description Model for {model purpose}
 */
class {ModelName} extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        // Fillable attributes
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        // Attribute casts
    ];

    /**
     * Create a new instance with dynamic table name.
     */
    public function __construct(array $attributes = [])
    {
        $this->table = config('{package-name}.table_names.main_table', '{package_name}_items');
        parent::__construct($attributes);
    }
}
```

## Contracts/Interfaces

Define clear contracts for package functionality:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\Contracts;

/**
 * {Interface} Contract
 *
 * @package Packages\Perspikapps\{PackageName}\Contracts
 * @description Contract defining {interface purpose}
 */
interface {Interface}
{
    /**
     * Contract method description.
     *
     * @param array $parameters Method parameters
     * @return mixed
     */
    public function handle(array $parameters = []): mixed;
}
```

## Package Dependencies

Composer.json structure for packages:

```json
{
    "name": "perspikapps/{package-name}",
    "description": "Package description",
    "type": "library",
    "license": "MIT",
    "version": "1.0.0",
    "keywords": ["laravel", "package", "flekskit"],
    "authors": [
        {
            "name": "PerspiKapps",
            "email": "contact@perspikapps.com"
        }
    ],
    "homepage": "https://github.com/perspikapps/{package-name}",
    "require": {
        "php": "^8.2",
        "illuminate/support": "^10.0|^11.0",
        "spatie/laravel-package-tools": "^1.16"
    },
    "require-dev": {
        "laravel/pint": "^1.0",
        "nunomaduro/collision": "^7.0|^8.0",
        "pestphp/pest": "^2.0|^3.0",
        "pestphp/pest-plugin-arch": "^2.0|^3.0",
        "pestphp/pest-plugin-laravel": "^2.0|^3.0"
    },
    "autoload": {
        "psr-4": {
            "Packages\\Perspikapps\\{PackageName}\\": "src/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Packages\\Perspikapps\\{PackageName}\\Tests\\": "tests/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Packages\\Perspikapps\\{PackageName}\\{PackageName}ServiceProvider"
            ],
            "aliases": {
                "{PackageName}": "Packages\\Perspikapps\\{PackageName}\\Facades\\{PackageName}"
            }
        }
    },
    "config": {
        "sort-packages": true
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
```

## Testing Structure

### Agent Responsibilities

The agent **must** both generate and run tests:

1. **Generate** tests for every new class, service, or command.
2. **Run** the affected tests immediately: `vendor/bin/sail artisan test --compact --filter=testName`.
3. **Fix** any failures before marking the task done.
4. **Run the full suite** once individual tests pass: `vendor/bin/sail artisan test --compact`.

### Test Structure

Comprehensive testing with complete PHPDoc:

```php
<?php

namespace Packages\Perspikapps\{PackageName}\Tests\Feature;

use Tests\TestCase;

/**
 * Tests for {FeatureName}
 *
 * @package Packages\Perspikapps\{PackageName}\Tests\Feature
 * @description Feature tests for {feature description}
 */
class {TestName} extends TestCase
{
    /**
     * Test {test description}.
     *
     * @return void
     */
    public function test_{test_name}(): void
    {
        // Test implementation
        $this->assertTrue(true);
    }
}
```

### Test Placement Rule (Mandatory)

- Tests must be colocated with the package they validate.
- Package-specific tests must be created under `packages/perspikapps/{package-name}/tests/Feature` or `packages/perspikapps/{package-name}/tests/Unit`.
- Package-specific fixtures must be stored under `packages/perspikapps/{package-name}/tests/Fixtures`.
- Root-level `tests/` is reserved for application-level tests and must not contain package-only tests.
- If tests are moved from root to a package, update any hardcoded fixture paths (for example `base_path(...)`) to package-local paths.

## Functional Requirements Documentation

Each package **must** maintain a `docs/` subfolder containing its functional requirements.

### Naming Convention

- Documentation files are named after the **concept** they describe, in PascalCase (e.g., `Setup.md`, `PermissionModel.md`, `WebhookHandling.md`).
- Sub-concept documentation goes in a folder with the **same name** as the parent concept file (e.g., `WebhookHandling/Payloads.md`).
- `README.md` is the main index file at every level: `docs/README.md` indexes all top-level concepts; `docs/{Concept}/README.md` indexes sub-concepts within that concept folder.
- Do **not** use generic names like `FUNCTIONAL.md` — name the file after what it describes.

### Example structure

```
docs/
├── README.md                        # Index of all top-level concepts
├── Setup.md                         # Top-level concept
├── PermissionModel.md               # Another top-level concept
├── PermissionModel/                 # Sub-concepts folder (same name as parent)
│   ├── README.md                    # Index of PermissionModel sub-concepts
│   ├── Roles.md
│   └── Scopes.md
└── WebhookHandling.md               # Another top-level concept
```

### Rules

- When adding a new feature, create or update the concept-named file in `docs/` that best describes it.
- When modifying existing behaviour, update the relevant concept doc in `docs/`.
- The `docs/` folder is the single source of truth for what the package is supposed to do.
- Do **not** place package docs in the root `docs/` directory — keep them colocated under the package.

### README.md Structure

````markdown
# {PackageName}

Brief package description and purpose.

## Features

- Feature list
- Clear value propositions
- Technical capabilities

## Installation

```bash
composer require perspikapps/{package-name}
```
````

## Configuration

```bash
php artisan vendor:publish --tag="{package-name}-config"
```

## Usage

Basic usage examples and code snippets.

## Requirements

- Laravel 11.x
- PHP 8.2+
- Additional requirements

## Documentation

- [Setup Guide](docs/SETUP.md)
- [Quick Reference](docs/QUICK_REFERENCE.md)

## License

MIT License - Part of the FleksKit ecosystem.

````

## Integration Patterns

### With Modules
- Packages should provide facades and services
- Modules register package interests via facades
- No direct dependencies between packages and modules

### With Other Packages
- Use composer dependencies for package-to-package communication
- Define clear contracts and interfaces
- Follow semantic versioning

### With External Services
- Encapsulate external API calls in service classes
- Provide configuration for API endpoints and keys
- Handle authentication and rate limiting

## Filament Integration

For packages that integrate with Filament:

```php
<?php

namespace Packages\Perspikapps\{PackageName};

use Filament\Contracts\Plugin;
use Filament\Panel;

/**
 * {PackageName} Filament Plugin
 *
 * @description Filament plugin for {PackageName} package
 */
class {PackageName}Plugin implements Plugin
{
    public function getId(): string
    {
        return '{package-name}';
    }

    public function register(Panel $panel): void
    {
        // Register resources, pages, widgets
    }

    public function boot(Panel $panel): void
    {
        // Boot logic
    }
}
````

## Publishing Assets

For packages with publishable assets:

```php
// In service provider boot method
if ($this->app->runningInConsole()) {
    // Configuration
    $this->publishes([
        __DIR__.'/../config/{package-name}.php' => config_path('{package-name}.php'),
    ], '{package-name}-config');

    // Views
    $this->publishes([
        __DIR__.'/../resources/views' => resource_path('views/vendor/{package-name}'),
    ], '{package-name}-views');

    // Assets
    $this->publishes([
        __DIR__.'/../resources/assets' => public_path('vendor/{package-name}'),
    ], '{package-name}-assets');

    // Migrations
    $this->publishes([
        __DIR__.'/../database/migrations' => database_path('migrations'),
    ], '{package-name}-migrations');
}
```

## Responsive Design Requirements for UI Packages

Packages providing UI components **must implement responsive design** following these standards:

### Mobile-First Approach

- **Base styles for mobile** (320px minimum), enhance for larger screens
- Use Tailwind breakpoints: `sm:` (640px), `md:` (768px), `lg:` (1024px), `xl:` (1280px), `2xl:` (1536px)
- Test at minimum widths: 320px, 768px, 1024px, 1440px

### Component Responsiveness

- **Flexible sizing**: Components adapt to container width using relative units
- **Responsive props**: Provide size/variant props that map to responsive classes
- **Breakpoint utilities**: Include classes like `hidden md:block` for conditional rendering
- **Container queries**: Consider using Tailwind's container query plugin when appropriate

### Layout Utilities

- **Flex/Grid**: Use responsive variants (`flex-col md:flex-row`, `grid-cols-1 md:grid-cols-3`)
- **Spacing**: Scale padding/margin with breakpoints (`p-4 md:p-6 lg:p-8`)
- **Width constraints**: Use `w-full`, `max-w-*` for proper responsive behavior
- **Aspect ratios**: Use `aspect-*` utilities for responsive media

### Typography & Content

- **Responsive text**: Scale font sizes (`text-base md:text-lg lg:text-xl`)
- **Line clamping**: Use `line-clamp-*` for responsive text truncation
- **Readable widths**: Constrain text with `max-w-prose` or similar

### Interactive Elements

- **Touch targets**: Minimum 44x44px on mobile devices
- **Hover/Focus**: Include both hover (desktop) and tap/focus (mobile) states
- **Accessibility**: Ensure keyboard navigation works across all breakpoints

### Documentation Requirements

- **Responsive examples**: Show component usage at different breakpoints
- **Breakpoint behavior**: Document how component changes at each breakpoint
- **Props documentation**: Explain responsive variants and options

## Best Practices

1. **Single Responsibility**: Each package should have a clear, single technical purpose
2. **Standardized Interfaces**: Use contracts and facades for consistent APIs
3. **Configuration**: Make packages configurable through config files and environment variables
4. **Documentation**: Provide comprehensive documentation with examples
5. **Testing**: Cover all public APIs with tests
6. **Versioning**: Follow semantic versioning for releases
7. **Dependencies**: Only depend on other packages, never on modules
8. **Compatibility**: Maintain Laravel version compatibility
9. **Responsive Design**: All UI components must be fully responsive and mobile-first

## Success Criteria

A FleksKit package is considered correctly implemented if:

- [ ] Follows standardized folder structure
- [ ] Uses Spatie Laravel Package Tools
- [ ] Provides clear configuration options
- [ ] Includes comprehensive documentation
- [ ] Tests generated and colocated in the package `tests/` directory
- [ ] Tests run and pass (no red tests left behind)
- [ ] Package-specific fixtures are colocated in the package `tests/Fixtures/` directory
- [ ] `docs/{Concept}.md` created or updated for every feature change
- [ ] Defines clear contracts/interfaces
- [ ] Uses appropriate naming conventions
- [ ] Publishes necessary assets
- [ ] Integrates well with other packages
- [ ] Does not depend on modules
- [ ] **UI components are fully responsive** (if package includes UI)
- [ ] **Mobile-first approach** used in all component designs
- [ ] **Responsive props** available for size/variant control
- [ ] **Documentation includes** responsive behavior and breakpoint examples
- [ ] **Components tested** at multiple viewport widths
- [ ] **Touch-friendly** interactive elements (minimum 44x44px)
