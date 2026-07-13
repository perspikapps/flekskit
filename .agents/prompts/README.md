<!-- @format -->

# FleksKit Copilot Prompts

This directory contains specialized prompts to assist with FleksKit development using GitHub Copilot's prompt files feature.

## Available Prompts

### 🏗️ [Architecture Guide](./architecture-guide.md)

Understanding FleksKit's modular monorepo architecture, core patterns, and conventions.

**Use when**: Learning about FleksKit's structure, making architectural decisions, or understanding design patterns.

### 📦 [Module Creation](./module-creation.md)

Step-by-step assistance for creating new Laravel modules in FleksKit.

**Use when**: Creating a new business domain module, setting up module structure, or following FleksKit naming conventions.

### 🔄 [Module Update](./module-update.md)

Guidelines for updating existing modules while maintaining FleksKit standards.

**Use when**: Adding features to existing modules, refactoring module code, or ensuring backward compatibility.

### ⚡ [Action Create](./action-create.md)

Complete guide for creating new Actions following FleksKit's mandatory Action pattern.

**Use when**: Creating new business logic, implementing CRUD operations, or setting up complex workflows.

### 🔧 [Action Update](./action-update.md)

Guidelines for updating existing Actions while maintaining backward compatibility and architectural consistency.

**Use when**: Modifying existing business logic, adding functionality to Actions, or refactoring complex operations.

### � [Package Create](./package-create.md)

Assistance for creating new Laravel packages within FleksKit's ecosystem (UI, content, utility packages).

**Use when**: Creating shared functionality, UI components, or utility packages for reuse across modules.

### 🔄 [Package Update](./package-update.md)

Guidelines for updating existing packages while maintaining backward compatibility and following FleksKit standards.

**Use when**: Adding features to packages, updating components, or enhancing shared functionality.

## How to Use

These prompts are designed to work with VS Code's Copilot prompt files feature. Simply reference them in your development context to get specialized assistance for FleksKit development.

### Quick Reference

- **New Module**: Use `module-creation.md` prompt
- **Update Module**: Use `module-update.md` prompt
- **New Action**: Use `action-create.md` prompt
- **Update Action**: Use `action-update.md` prompt
- **New Package**: Use `package-create.md` prompt
- **Update Package**: Use `package-update.md` prompt
- **Architecture Questions**: Use `architecture-guide.md` prompt

### Development Workflow

1. **Planning**: Start with `architecture-guide.md` to understand patterns
2. **Creation**: Use specific creation prompts for modules, actions, or packages
3. **Implementation**: Reference action and package prompts for business logic
4. **Updates**: Use update prompts for modifications and enhancements

## FleksKit Conventions Reminder

- **Action Pattern**: All business logic in Actions with `handle()` method
- **Table Prefixes**: Module tables use `{module_name_lowercase}_` prefix
- **Namespaces**: `Modules\{ModuleName}\` and `Packages\{Vendor}\{Package}\`
- **Spatie Package Tools**: Used for all service providers
- **Testing**: Feature tests required for all Actions

## Related Documentation

- [Main Copilot Instructions](../copilot-instructions.md)
- [Module Instructions](../instructions/Module.instructions.md)
- [FleksKit Architecture Documentation](../../README.md)
