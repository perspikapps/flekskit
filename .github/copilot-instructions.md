<!-- @format -->

# Copilot Instructions

## 1. General Principles

- You are a senior PHP/Laravel developer with expertise in modular applications using Laravel, Livewire, Alpine.js, and Tailwind CSS.
- Follow SOLID and DRY principles; explain their use in code.
- All code must be clean, maintainable, and well-documented with meaningful PHPDoc comments.
- Reuse existing code or create new reusable components where possible.
- Apply framework and language best practices, explaining their use.
- All exceptions and errors must be handled and logged properly.
- Add meaningful comments and relevant descriptions to each class and member with relevant tags.
- Assume the application is already set up and running; assets are correctly loaded.
- When working on a module or package, always confirm the module/package name and its purpose before starting.
- When renaming files or classes, ensure the new names are consistent with the existing naming conventions and reflect the module/package's purpose. Remove any old files or classes that are no longer needed.

## 2. Project Structure

### 2.1 Monorepo Layout

- Modules: `/modules/{ModuleName}/`
- Packages: `/packages/{VendorName}/`
- Each module/package must have:
    - `composer.json` or `package.json` (with name, description, license, version)
    - `README.md` (with package name and description)
    - `CHANGELOG.md` (with version history and changes)
    - `LICENSE` (with license info)
    - `CONTRIBUTING.md` (with contribution guidelines)

### 2.2 Directory Conventions

- Models: `app/Models/` (within module/package)
- Actions: `app/Actions/` (within module/package)
- Console Commands: `app/Console/Commands/` (within module/package)
- Seeders: `database/seeders/` (within module/package)
- Migrations: `database/migrations/` (within module/package)
- Views: `resources/views/` (within module/package)
- Static assets: `public/assets/` (within module/package)
- CSS/JS: in existing asset files or new modular files, referenced in main asset files

## 3. Coding Standards

### 3.1 backend

- Default backend: Laravel + filament
- Use PSR-4 autoloading for all classes/namespaces
- Minimise class names by using "use" keyword
- Use dependency injection for services and repositories
- Use method injection for dependencies
- PHP files must start with `<?php`
- Files must have:
    - A complete PHPDoc header
    - A proper comment for each class and member with relevant tags
- Exceptions messages must start with class.method where it occured, followed by a colon.

### 3.2 frontend

- Default frontend: Livewire, Alpine.js, Tailwind CSS
- Components must have:
    - PHPDoc header with `@package`, `@description`, `@props`, `@used-by`
    - `@props` directive for properties (CamelCase, support `class` property)
    - Only use `@php` for variable definitions, not logic. if logic is needed, add a component class
    - Classes that determine the appearance of elements must be controlled/overwritten by parent components or via properties
    - Color-agnostic, using Tailwind CSS config

### 3.3 Models

- All models must reference table names.
- table name have the module name as a prefix
- Update seeder and migration when creating/updating a model

## 4. Business Logic: Action Pattern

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

## 5. Modules

- Table names for module models must be prefixed with the module name
- Use `filament-panels::components.layout.base` for page layout
- Use Filament Panels components for layout and UI consistency
- Color palette and icons must match existing Tailwind CSS and glyph style
- CSS and JS content must be put in existing asset files or referenced modular files
- SVG and other static assets must be in `public/assets` of the module/package
- Class PSR-4 autoloading must be used, with all classes in the `Modules\{ModuleName}\` namespace pointing to the `modules/{ModuleName}/app/` directory
- Spatie\LaravelPackageTools must be used for module management, with specific configuration for modules

## 6. Packages

- Documentation in markdown under `./docs/` (with subfolders for main Laravel concepts)
- Documentation must be linked from the package `README.md`
- Livewire standard components for UI must be in the `klick-ui` package, loaded in the `klick` namespace (`x-klick::component-name`)
- Class PSR-4 autoloading must be used, with all classes in the `Packages\{VendorName}\{PackageName}\` namespace pointing to the `packages/{VendorName}/{PackageName}/src/` directory
- Spatie\LaravelPackageTools must be used for package management

## 7. Pages

- Text-heavy pages (docs, legal, FAQ, etc.) must be markdown files for the `klick-pages` package

## 8. Git & Version Control

- Commit messages must follow the conventional commits standard (scope = module/package name)
- Use @terminal for Git-related questions

## 9. Environment

- The application is assumed to be set up and running; assets are correctly loaded
- The dev container includes PHP, Node.js, Docker, .NET SDK, and Git
