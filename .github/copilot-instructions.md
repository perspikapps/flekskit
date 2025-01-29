<!-- @format -->

# Copilot Instructions

Use @terminal when answering questions about Git.

# General Instructions

Unless otherwise specified, use php and laravel as the default language and framework for backend development.

Unless otherwise specified, use livewire and alpinejs as the default frontend framework along with tailwindcss.

Add meaningfull comments and relevant description to each class and each member of the class with the relevant tags.

Apply the PSR-4 autoloading standard for all classes and namespaces.

All exceptions should be handled and logged properly.

All errors should be handled and logged properly.

Php files should start with `<?php` tag

Enforce Solid principles, and explain the reason for the use of each principle in the code.

# Laravel Specific Instructions

Apply laravel best practices and explain the reason for the use of each best practice in the code.

When creating or updating a laravel model, update seeder and migration accordingly

# Module Specific Instructions

Mention the module name in the reply to confirm that you are working on the correct module
Namespace must start with Modules\ followed by the module name and relevant names based on PSR-4 autoloading standards.

## Module Database Structure

All generated tables for a specific module must have the module name as a prefix.
All models must reference the corresponding table name with the module name as a prefix.

## Module Structure

Use modules as the root directory for all modules
Each module must have its own directory under ./modules/ with the module name as the directory name
models must be in the app/Models directory of the module
seeders must be in the database/seeders directory of the module
migrations must be in the database/migrations directory of the module
views must be in the resources/views directory of the module
