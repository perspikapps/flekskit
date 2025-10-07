<!-- @format -->

# Copilot Instructions for FleksKit

## 1. Architecture Overview

**FleksKit** is a modular Laravel monorepo using:

- **Laravel 11 + Filament 3** for backend/admin panels
- **Livewire 3 + Alpine.js + Tailwind CSS** for reactive UI
- **Modular architecture** with independent modules and packages
- **Action Pattern** for all business logic (no logic in controllers)
- **Automatic asset compilation** via Vite with module discovery

### Key Conventions

- Use `art` command instead of `php artisan` (aliased in dev container)
- Module status controlled via `modules_statuses.json` (enables/disables modules)
- All business logic in Actions with single `handle()` method
- Model table names prefixed with module name (e.g., `taskadabra_tasks`)
- UI components in `klick-ui` package with `x-klick::` namespace

## 2. Development Workflow

### Essential Commands

```bash
# Start development server with hot reload
npm run dev

# Build assets for production
npm run build

# Database operations
art migrate:fresh --seed # Fresh DB with seeding
art optimize             # Clear all caches

# IDE support
art ide-helper:generate --ansi # Generate IDE helpers
art ide-helper:models --write  # Update model annotations
```

### Module Management

- Modules are enabled/disabled via `modules_statuses.json`
- Each module has independent `composer.json`, `package.json`, and `vite.config.js`
- Assets automatically discovered and compiled by main Vite config
- Example enabled modules: `SynoPkgHub`, `Skedulr`

### Available VS Code Tasks

- **❇️ Optimize**: `art optimize` (clear caches)
- **🔄️ Refresh**: `art migrate:fresh --seed` (reset database)
- **📝 Ide Helper**: Generate IDE helpers and model annotations

## 3. Directory Structure & Namespaces

### Monorepo Layout

```
modules/{ModuleName}/app/          → Modules\{ModuleName}\
packages/perspikapps/{Name}/src/   → Packages\Perspikapps\{Name}\
```

### Module Structure (example: `modules/Taskadabra/`)

```
app/
├── Actions/           # Business logic (Action pattern)
├── Filament/         # Admin panels & resources
├── Http/             # Controllers (minimal logic)
├── Models/           # Eloquent models
└── Providers/        # Module service providers
config/               # Module-specific config
database/             # Migrations, seeders, factories
resources/            # Views, assets
routes/               # Web/API routes
tests/                # Feature & unit tests
```

### Package Structure (example: `packages/perspikapps/klick-ui/`)

```
src/                  # Package source code
resources/views/      # Blade components & views
config/               # Package configuration
docs/                 # Markdown documentation
```

## 4. Coding Standards

### Backend (Laravel + Filament)

- Use PSR-4 autoloading with proper namespaces
- Minimize imports with `use` statements
- Exception messages: `ClassName.methodName: error description`
- PHPDoc required for all classes and methods
- Use dependency injection and method injection

### Frontend (Livewire + Alpine.js + Tailwind)

- Components require PHPDoc with `@package`, `@description`, `@props`, `@used-by`
- `@props` directive for component properties (CamelCase, support `class`)
- Use `@php` only for variable definitions, not business logic
- Make styles configurable via props or parent components
- Color-agnostic using Tailwind config

### Responsive Design (Mandatory)

- **All designs must be responsive** and work seamlessly across all device sizes
- Use **mobile-first approach**: base styles for mobile, then scale up with breakpoints
- **Tailwind breakpoints**: `sm:` (640px), `md:` (768px), `lg:` (1024px), `xl:` (1280px), `2xl:` (1536px)
- **Required responsive patterns**:
  - Layout: Use `flex`, `grid` with responsive variants (e.g., `flex-col md:flex-row`, `grid-cols-1 md:grid-cols-2 lg:grid-cols-3`)
  - Spacing: Adjust padding/margin for different screens (e.g., `px-4 md:px-6 lg:px-8`, `py-8 md:py-12 lg:py-16`)
  - Typography: Scale text sizes responsively (e.g., `text-xl md:text-2xl lg:text-4xl`)
  - Width: Use responsive width utilities (e.g., `w-full md:w-1/2 lg:w-1/3`, `max-w-7xl`)
  - Visibility: Show/hide elements per breakpoint (e.g., `hidden md:block`, `md:hidden`)
  - Navigation: Mobile hamburger menus, desktop horizontal menus
- **Container usage**: Wrap content in `.container` with `.mx-auto` for centered responsive layouts
- **Touch targets**: Minimum 44x44px for interactive elements on mobile
- **Test on multiple viewports**: Always verify designs at 320px, 768px, 1024px, and 1440px widths
- **Avoid fixed widths**: Use relative units (`%`, `vw`, `vh`) or Tailwind utilities instead of absolute pixels
- **Images and media**: Use responsive images with `w-full`, `h-auto`, and appropriate aspect ratios
- **Forms**: Stack form elements vertically on mobile, allow horizontal layouts on larger screens

### Models & Database

- Table names prefixed with module name: `{module_name}_{table}`
- For model inheritance: use `HasParentModel` trait and extend parent
- Always update migrations/seeders when modifying models
- Example: `SynoPkgHubUser` extends `User` with `HasParentModel`

## 5. Business Logic: Action Pattern

- Controllers only orchestrate the request, validate data, and delegate business logic:
- All business logic must use the Action pattern:
    - Directory: `Actions/` (with subdirectories as needed)
    - Naming: Infinitive verb + Noun + property/feature (no "Action" suffix)
    - Only one public method named `handle() : void`
    - Request/response agnostic (no direct Request/Response handling)
    - Enforce business rules via exceptions
- For each action, also create:
    - Test class: `tests/Feature/Actions/`
    - Console command: `app/Console/Commands/`
- Controlers rely on actions to handle business logic, obtaining them via method injection.

## 6. Modules

- Table names for module models must be prefixed with the module name
- Use `filament-panels::components.layout.base` for page layout
- Use Filament Panels components for layout and UI consistency
- Color palette and icons must match existing Tailwind CSS and glyph style
- CSS and JS content must be put in existing asset files or referenced modular files
- SVG and other static assets must be in `public/assets` of the module/package
- Class PSR-4 autoloading must be used, with all classes in the `Modules\{ModuleName}\` namespace pointing to the `modules/{ModuleName}/app/` directory
- Spatie\LaravelPackageTools must be used for module management, with specific configuration for modules
- Filament resources must be registered with their respective module clusters
- **All module views and pages must be fully responsive** following mobile-first design principles

## 7. Packages

- Documentation in markdown under `./docs/` (with subfolders for main Laravel concepts)
- Documentation must be linked from the package `README.md`
- Livewire standard components for UI must be in the `klick-ui` package, loaded in the `klick` namespace (`x-klick::component-name`)
- Class PSR-4 autoloading must be used, with all classes in the `Packages\{VendorName}\{PackageName}\` namespace pointing to the `packages/{VendorName}/{PackageName}/src/` directory
- Spatie\LaravelPackageTools must be used for package management
- Filament resources must be registered with their respective package menu
- **All UI components in packages must be fully responsive** with mobile-first design and responsive props

## 8. Pages

- Text-heavy pages (docs, legal, FAQ, etc.) must be markdown files for the `klick-pages` package

## 9. Git & Version Control

- Commit messages must follow the conventional commits standard (scope = module/package name)
- Use @terminal for Git-related questions

## 10. Environment

- The application is assumed to be set up and running; assets are correctly loaded
- The dev container includes PHP, Node.js, Docker, .NET SDK, and Git
- use `art` as artisan alias, `npm` for Node.js commands, and `docker` for Docker commands
