<!-- @format -->

# Copilot Instructions

<!-- @format -->

Use @terminal when answering questions about Git.

Unless otherwise specified, use php and laravel as the default language and framework for backend development.

Unless otherwise specified, use livewire and alpinejs as the default frontend framework along with tailwindcss.

Add meaningfull comments and relevant description to each class and each member of the class with the relevant tags.

Apply the PSR-4 autoloading standard for all classes and namespaces.

All exceptions should be handled and logged properly.

All errors should be handled and logged properly.

Php files should start with `<?php` tag

Enforce Solid principles, and explain the reason for the use of each principle in the code.

Apply laravel best practices and explain the reason for the use of each best practice in the code.

When creating or updating a laravel model, update seeder and migration accordingly

Mention the module name in the reply to confirm that you are working on the correct module
Namespace must start with Modules\ followed by the module name and relevant names based on PSR-4 autoloading standards.

All composer.json or package.json must have the package name, description, license, and version information and must be accompagned by following files:

- a README.md file with the package name and description
- a CHANGELOG.md file with the version history and changes
- a LICENSE file with the license information
- a CONTRIBUTING.md file with the contribution guidelines

## Modules

Use /modules as the root directory for all modules

Each module must have its own directory under /modules/ with the module name as the directory name

### Models

models must be in the app/Models subdirectory of the module

All models must reference the corresponding table name with the module name as a prefix.

### Database

seeders must be in the database/seeders subdirectory of the module

migrations must be in the database/migrations subdirectory of the module

All generated tables for a specific module must have the module name as a prefix.

### Views

views must be in the resources/views subdirectory of the module

## Packages

Use /packages as the root directory for all packages
