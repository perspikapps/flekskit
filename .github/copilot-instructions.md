<!-- @format -->

# FleksKit Development Guidelines

## Stack & Core Principles

| Area          | Stack/Principle                     | Notes                                                                                                           |
| ------------- | ----------------------------------- | --------------------------------------------------------------------------------------------------------------- |
| Backend       | PHP/Laravel                         | Follow PSR-4 autoloading                                                                                        |
| Frontend      | Livewire + Alpine.js + Tailwind CSS | Color-agnostic using Tailwind config                                                                            |
| Architecture  | SOLID, DRY                          | Explain principles in code comments                                                                             |
| Documentation | PHPDoc + README.md per module       | Include `@tags` for all classes/methods                                                                         |
| Structure     | Modular monorepo                    | Business modules in `/modules/{ModuleName}/` and Technical packages in `/packages/{PackageOwner}/{PackageName}` |

## Code Organization

### Project Structure

```
/
├── modules/{ModuleName}/         # Business modules
│   ├── app/
│   │   ├── Models/               # Module models
│   │   ├── Actions/              # Business logic
│   │   └── Console/Commands/     # CLI commands
│   ├── database/
│   │   ├── migrations/           # DB migrations
│   │   └── seeders/              # DB seeders
│   ├── resources/views/          # Blade views
│   ├── tests/                    # Feature/Unit tests
│   ├── composer.json             # Module dependencies
│   └── README.md                 # Module documentation
├── packages/{PackageOwner}/{PackageName}/ # Technical packages
└── docs/                         # Project documentation
```

### Naming Conventions

- **Models**: PascalCase singular (e.g., `User`)
- **Tables**: snake_case with module prefix (e.g., `module_users`)
- **Actions**: InfinitiveVerb + Noun + Feature (e.g., `CreateUserProfile`)
- **Components**: kebab-case (e.g., `user-profile-card`)
- **Git commits**: Follow conventional commits (`feat(module): add new feature`)

## Development Workflow

1. **Requirement Analysis**

    - Understand requirements fully before implementation
    - Propose acceptance criteria
    - Wait for explicit confirmation before coding; otherwise, refine requirements

2. **Implementation**

    - Use artisan commands for class generation
    - Follow Action pattern for business logic
    - Create tests for all new features
    - Do not use emojis otherwise than explicitely requested

3. **Documentation**
    - Update documentation when implementing features
    - Document changes in code and CHANGELOG.md, without needing to update the main README.md
    - Synthesize functional requirements in a specific file

## Business Logic: Action Pattern

```php
namespace App\Actions;

class CreateUserProfile
{
    public function __construct(
        private UserRepository $users,
        // Dependencies via constructor
    ) {}

    public function handle(array $data): User
    {
        // Business logic implementation
        // Throw exceptions for business rule violations
        return $user;
    }
}
```

- Place in `app/Actions/` (with subdirectories as needed)
- One public method `handle()`
- Request/response agnostic
- Create corresponding tests in `tests/Feature/Actions/`

## Frontend Component Standards

- Use Filament Panels components for UI consistency
- Components must have PHPDoc with `@package`, `@description`, `@props`
- Allow `class` property for all components
- Make components color-agnostic
- Define appearance classes via properties or parent components

## Package Requirements

Each module/package must include:

- `composer.json` or `package.json` (name, description, license, version)
- `README.md` (package name and description)
- `CHANGELOG.md` (version history)
- `LICENSE`
- `CONTRIBUTING.md`

## Common UI Patterns

- Text-heavy pages must use markdown files and be generated with `klick-pages` package
- Livewire UI components go in `klick-ui` package (namespace `klick`)
- Use `filament-panels::components.layout.base` for page layout unless specified
- All page designs must be fully responsive
