---
applyTo: 'Modules/**'
---

<!-- @format -->

# Module Development Guide for FleksKit

Comprehensive guide for AI coding agents to create or update Laravel modules in FleksKit.

## Architecture Overview

FleksKit is a modular Laravel monorepo that uses:

- **Laravel 11 + Filament 3** for backend/admin panels
- **Livewire 3 + Alpine.js + Tailwind CSS** for reactive UI
- **Modular architecture** with independent modules and packages
- **Action Pattern** for all business logic (no logic in controllers)
- **Automatic asset compilation** via Vite with module discovery

## Module Structure

A FleksKit module follows this standardized structure:

```
modules/{ModuleName}/
├── app/
│   ├── Actions/              # Business logic (Action Pattern)
│   ├── Filament/            # Filament resources & panels
│   │   ├── Clusters/        # Clusters to group resources
│   │   └── {ModuleName}Plugin.php
│   ├── Http/                # Controllers (minimal logic)
│   │   └── Controllers/
│   ├── Models/              # Eloquent models
│   ├── Providers/           # Module service providers
│   │   ├── {ModuleName}ServiceProvider.php (main)
│   │   ├── RouteServiceProvider.php
│   │   ├── EventServiceProvider.php
│   │   └── AuthServiceProvider.php (if needed)
│   └── View/Components/     # Blade components
├── config/
│   └── config.php           # Module configuration
├── database/
│   ├── migrations/          # Migrations with table prefix
│   ├── seeders/            # Module seeders
│   └── factories/          # Factories for testing
├── resources/
│   ├── views/              # Blade views
│   ├── css/                # Module-specific styles
│   └── js/                 # Module-specific JavaScript
├── routes/
│   ├── web.php             # Web routes with prefix
│   └── api.php             # API routes with prefix
├── tests/
│   ├── Feature/            # Feature tests
│   ├── Unit/               # Unit tests
│   └── Fixtures/           # Test fixtures colocated with tests
├── docs/                   # Functional requirements & documentation
│   ├── README.md           # Index of all top-level concepts
│   ├── {Concept}.md        # One file per top-level concept
│   └── {Concept}/          # Sub-concept folder (same name as parent file)
│       ├── README.md       # Index of sub-concepts in this folder
│       └── {SubConcept}.md # One file per sub-concept
├── composer.json           # Module dependencies
├── package.json            # NPM assets for module
├── vite.config.js          # Vite configuration
├── module.json             # Module metadata
└── README.md               # Module documentation
```

## Naming Conventions

### Modules

- **Module name**: PascalCase (e.g., `SynoPkgHub`, `Taskadabra`)
- **Namespace**: `Modules\{ModuleName}\`
- **Base path**: `modules/{ModuleName}/app/`
- **Naming requirement**: If name is not specified, create a compelling name containing the letter 'k' (following FleksKit branding pattern)

### Database Tables

- **Mandatory prefix**: `{module_name_lowercase}_` (e.g., `synopkg_packages`, `taskadabra_tasks`)
- **Table names**: snake_case with module prefix

### Classes and Files

- **Main Service Provider**: `{ModuleName}ServiceProvider`
- **Filament Plugin**: `{ModuleName}Plugin`
- **Actions**: Infinitive verb + Noun + property/feature (no "Action" suffix)

## Main Service Provider

Each module must have a main service provider using Spatie Laravel Package Tools:

```php
<?php

namespace Modules\{ModuleName}\Providers;

use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Facades\Blade;
use Nwidart\Modules\Facades\Module;
use Nwidart\Modules\Traits\PathNamespace;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class {ModuleName}ServiceProvider extends PackageServiceProvider
{
    use PathNamespace;

    protected string $moduleName = '{ModuleName}';
    protected string $moduleNameLower = '{module_name_lower}';

    public function configurePackage(Package $package): void
    {
        $package
            ->name($this->moduleNameLower)
            ->hasConfigFile('config')
            ->hasViews($this->moduleNameLower)
            ->setBasePath(Module::getModulePath($this->moduleNameLower).'app');
    }

    public function bootingPackage()
    {
        // Blade Component Namespace
        $ns = \Config::get('modules.namespace');
        Blade::componentNamespace($ns.'\\'.$this->moduleName.'\\View\\Components', $this->moduleNameLower);
    }

    public function packageRegistered()
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

        // If module is enabled, register Filament colors
        if (Module::isEnabled($this->moduleName)) {
            FilamentColor::register([
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Blue,
                'primary' => Color::Indigo,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ]);
        }
    }
}
```

## Filament Plugin

Each module must have a Filament plugin to integrate resources:

```php
<?php

namespace Modules\{ModuleName}\Filament;

use Coolsam\Modules\Concerns\ModuleFilamentPlugin;
use Filament\Contracts\Plugin;
use Filament\Panel;

class {ModuleName}Plugin implements Plugin
{
    use ModuleFilamentPlugin;

    public function getModuleName(): string
    {
        return '{ModuleName}';
    }

    public function getId(): string
    {
        return '{module_id}';
    }

    public function boot(Panel $panel): void
    {
        // Plugin boot logic if needed
    }
}
```

## Action Pattern

All business logic must use the Action pattern:

```php
<?php

namespace Modules\{ModuleName}\Actions;

/**
 * Action for [action description]
 *
 * @package Modules\{ModuleName}\Actions
 * @description [Detailed action description]
 */
class {ActionName}
{
    /**
     * Execute the main action.
     *
     * @param array $parameters Action parameters
     * @return mixed
     * @throws \Exception If an error occurs
     */
    public function handle(array $parameters = []): mixed
    {
        // Business logic here
        // No direct Request/Response manipulation
        // Enforce business rules via exceptions

        return $result;
    }
}
```

## Migrations with Prefixes

Migrations must use table prefixes:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('{module_prefix}_{table_name}', function (Blueprint $table) {
            $table->id();
            // Table columns
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('{module_prefix}_{table_name}');
    }
};
```

## Models with Prefixed Tables

```php
<?php

namespace Modules\{ModuleName}\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * {ModelName} Model
 *
 * @package Modules\{ModuleName}\Models
 * @description [Model description]
 */
class {ModelName} extends Model
{
    /**
     * Table name with module prefix.
     *
     * @var string
     */
    protected $table = '{module_prefix}_{table_name}';

    /**
     * Mass assignable attributes.
     *
     * @var array
     */
    protected $fillable = [
        // List of attributes
    ];

    // Relations and methods
}
```

## Filament Resources

Filament resources must be organized in clusters:

```php
<?php

namespace Modules\{ModuleName}\Filament\Clusters\{ModuleName}\Resources;

use Filament\Resources\Resource;
use Modules\{ModuleName}\Filament\Clusters\{ModuleName};
use Modules\{ModuleName}\Models\{ModelName};

class {ModelName}Resource extends Resource
{
    protected static ?string $model = {ModelName}::class;
    protected static ?string $cluster = {ModuleName}::class;
    protected static bool $isScopedToTenant = false; // or true depending on need

    // Form, table configuration, etc.
}
```

## Module Configuration

`config/config.php` file:

```php
<?php

return [
    'name' => '{ModuleName}',

    // Module-specific configuration
    'settings' => [
        // Default parameters
    ],
];
```

## Routes with Prefixes

`routes/web.php` file:

```php
<?php

use Illuminate\Support\Facades\Route;
use Modules\{ModuleName}\Http\Controllers\{ControllerName};

// Routes with automatic prefix managed by RouteServiceProvider
Route::get('/', [{ControllerName}::class, 'index'])->name('index');
```

## Module Metadata

`module.json` file:

```json
{
    "name": "{ModuleName}",
    "description": "Module description",
    "alias": "{ModuleName}",
    "files": [],
    "keywords": [],
    "priority": 100,
    "providers": [
        "Modules\\{ModuleName}\\Providers\\{ModuleName}ServiceProvider"
    ]
}
```

## Asset Management

`vite.config.js` file:

```javascript
import { defineConfig } from 'vite'

export default defineConfig({
    build: {
        outDir: '../../public/build-{module_name_lower}',
        emptyOutDir: true,
        manifest: true,
        rollupOptions: {
            input: {
                '{module_name_lower}': 'resources/js/app.js',
                '{module_name_lower}-css': 'resources/css/app.css',
            },
        },
    },
})
```

## Tests

### Test Placement Rule (Mandatory)

- Tests must be colocated with the module they validate.
- Module-specific tests must be created under `modules/{ModuleName}/tests/Feature` or `modules/{ModuleName}/tests/Unit`.
- Module-specific fixtures must be stored under `modules/{ModuleName}/tests/Fixtures`.
- Root-level `tests/` is reserved for application-level tests and must not contain module-only tests.

### Agent Responsibilities

The agent **must** both generate and run tests:

1. **Generate** tests for every new Action, controller, or feature change.
2. **Run** the affected tests immediately: `vendor/bin/sail artisan test --compact --filter=testName`.
3. **Fix** any failures before marking the task done.
4. **Run the full suite** once individual tests pass: `vendor/bin/sail artisan test --compact`.

### Test Structure

Test structure with complete PHPDoc:

```php
<?php

namespace Modules\{ModuleName}\Tests\Feature;

use Tests\TestCase;

/**
 * Tests for {FeatureName}
 *
 * @package Modules\{ModuleName}\Tests\Feature
 * @description Feature tests for {FeatureName}
 */
class {TestName} extends TestCase
{
    /**
     * Test [test description].
     *
     * @return void
     */
    public function test_{test_name}(): void
    {
        // Test logic
    }
}
```

## Functional Requirements Documentation

Each module **must** maintain a `docs/` subfolder containing its functional requirements.

### Naming Convention

- Documentation files are named after the **concept** they describe, in PascalCase (e.g., `PackageManagement.md`, `Authentication.md`).
- Sub-concept documentation goes in a folder with the **same name** as the parent concept file (e.g., `PackageManagement/Installation.md`).
- `README.md` is the main index file at every level: `docs/README.md` indexes all top-level concepts; `docs/{Concept}/README.md` indexes sub-concepts within that concept folder.
- Do **not** use generic names like `FUNCTIONAL.md` — name the file after what it describes.

### Example structure

```
docs/
├── README.md                        # Index of all top-level concepts
├── PackageManagement.md             # Top-level concept
├── PackageManagement/               # Sub-concepts folder (same name as parent)
│   ├── README.md                    # Index of PackageManagement sub-concepts
│   ├── Installation.md
│   └── Versioning.md
└── Authentication.md                # Another top-level concept
```

### Rules

- When adding a new feature, create or update the concept-named file in `docs/` that best describes it.
- When modifying existing behaviour, update the relevant concept doc in `docs/`.
- The `docs/` folder is the single source of truth for what the module is supposed to do.
- Do **not** place module docs in the root `docs/` directory — keep them colocated under the module.

## Activation/Deactivation

Modules are controlled via `modules_statuses.json`:

```json
{
    "{ModuleName}": true
}
```

## Specific Artisan Commands

To create a new module:

```bash
art module:make {ModuleName}
```

## Responsive Design Requirements

All module UIs **must be fully responsive** and follow these guidelines:

### Mobile-First Design Approach

- **Start with mobile** (320px minimum width) and progressively enhance for larger screens
- Base styles apply to mobile, use breakpoint prefixes for larger screens
- Use Tailwind's responsive breakpoints: `sm:` (640px), `md:` (768px), `lg:` (1024px), `xl:` (1280px), `2xl:` (1536px)

### Layout Patterns

- **Flexbox**: `flex flex-col md:flex-row` for responsive direction changes
- **Grid**: `grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3` for responsive columns
- **Container**: Use `.container .mx-auto` with responsive padding: `px-4 md:px-6 lg:px-8`
- **Spacing**: Scale spacing responsively: `py-8 md:py-12 lg:py-16`, `gap-4 md:gap-6 lg:gap-8`

### Typography & Content

- **Headings**: Scale text sizes: `text-2xl md:text-3xl lg:text-4xl xl:text-5xl`
- **Body text**: Use `text-base md:text-lg` for better readability on larger screens
- **Line length**: Constrain text width: `max-w-prose` or `max-w-2xl` for optimal reading
- **Responsive utilities**: `whitespace-normal`, `break-words`, `overflow-hidden`

### Components & Navigation

- **Navigation**: Mobile hamburger menu, desktop horizontal menu with `hidden md:flex`
- **Cards**: Stack on mobile, grid on desktop: `flex flex-col md:grid md:grid-cols-2`
- **Buttons**: Full width on mobile: `w-full md:w-auto`
- **Forms**: Vertical stacking on mobile, horizontal on desktop when appropriate

### Images & Media

- **Responsive images**: Always use `w-full h-auto` with appropriate aspect ratios
- **Image containers**: Use `aspect-video`, `aspect-square` with responsive variants
- **Icons**: Scale icon sizes: `w-6 h-6 md:w-8 md:h-8 lg:w-10 lg:h-10`

### Interactive Elements

- **Touch targets**: Minimum 44x44px on mobile (use `min-h-[44px] min-w-[44px]`)
- **Hover states**: Use `hover:` for desktop, ensure tap states work on mobile
- **Focus states**: Always include visible focus indicators for accessibility

### Module-Specific CSS

- **Media queries**: Include responsive adjustments in module CSS files
- **Viewport considerations**: Test at 320px, 768px, 1024px, 1440px widths
- **Content wrapper**: Use `.content-wrapper` with responsive min-height

### Testing & Validation

- **Browser DevTools**: Test responsive design in Chrome/Firefox DevTools
- **Real devices**: Verify on actual mobile devices when possible
- **Orientation**: Test both portrait and landscape orientations
- **Edge cases**: Check overflow, scrolling, and text wrapping at various widths

## Best Practices

1. **Separation of concerns**: Actions for business logic, controllers for orchestration
2. **Consistent naming**: Follow FleksKit naming conventions
3. **Documentation**: PHPDoc mandatory for all classes and methods
4. **Tests**: Cover Actions and main features
5. **Migrations**: Always use table prefixes
6. **Assets**: Independent Vite configuration per module
7. **Localization**: Multi-language support via translation files
8. **Responsive design**: All UIs must be fully responsive following mobile-first approach

## External Integrations

For modules requiring external integrations (GitHub, APIs, etc.):

1. Use dedicated packages (`perspikapps/laravel-github-app`, etc.)
2. Register interests via appropriate facades
3. Respect multi-tenant visibility patterns

## Success Criteria

A FleksKit module is considered correctly implemented if:

- [ ] Folder structure respected
- [ ] Main service provider functional
- [ ] Filament plugin configured
- [ ] Tables with correct prefixes
- [ ] Actions for business logic
- [ ] Tests generated and colocated in `modules/{ModuleName}/tests/`
- [ ] Tests run and pass (no red tests left behind)
- [ ] Assets compilable via Vite
- [ ] Complete PHPDoc documentation
- [ ] `docs/{Concept}.md` created or updated for every feature change
- [ ] Activation/deactivation functional
- [ ] **All views are fully responsive** (mobile-first, tested at 320px, 768px, 1024px, 1440px)
- [ ] **Responsive layouts** use flexbox/grid with breakpoint variants
- [ ] **Touch targets** meet minimum 44x44px on mobile
- [ ] **Navigation** adapts between mobile and desktop
- [ ] **Images and media** scale appropriately with responsive utilities
- [ ] **Typography** scales with viewport using responsive text classes
