# TDD Development Guide

## Overview

This Laravel project follows Test-Driven Development (TDD) principles with SOLID design patterns and KISS methodology. All development must follow the RED-GREEN-REFACTOR cycle.

## 🚀 Quick Start

### 1. Environment Setup

```bash
# Install dependencies
composer install
npm install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Run migrations
php artisan migrate

# Run tests to ensure everything works
php artisan test
```

### 2. Development Workflow

```bash
# 1. RED: Write a failing test
php artisan make:test ExampleTest --unit

# 2. GREEN: Make the test pass with minimal code
# Write just enough code to pass the test

# 3. REFACTOR: Improve code while keeping tests passing
# Run tests frequently: php artisan test --testsuite=Unit
```

## 📋 Development Guidelines

### Test-Driven Development (TDD)

#### The TDD Cycle
1. **RED**: Write a failing test first
2. **GREEN**: Write minimal code to make test pass
3. **REFACTOR**: Improve code while keeping tests green

#### Test Organization
```
tests/
├── Unit/           # Unit tests (no external dependencies)
│   ├── Models/     # Model tests
│   └── Services/   # Service tests
├── Feature/        # Feature tests (with external dependencies)
├── E2E/           # End-to-end tests
└── TestTools/     # Debug utilities (ignored by git)
```

#### Writing Tests

**Unit Test Example:**
```php
<?php

namespace Tests\Unit\Models;

use App\Models\User;
use Tests\ModelTestCase;

class UserTest extends ModelTestCase
{
    protected string $modelClass = User::class;

    public function test_user_has_required_attributes(): void
    {
        $this->assertHasFillable('name');
        $this->assertHasFillable('email');
        $this->assertHasFillable('password');
    }

    public function test_user_has_proper_casts(): void
    {
        $this->assertHasCast('email_verified_at', 'datetime');
        $this->assertHasCast('password', 'hashed');
    }
}
```

### SOLID Principles

#### 1. Single Responsibility Principle (SRP)
Each class should have only one reason to change.

**Good Example:**
```php
// Service handles only search operations
class ProfileSearchService
{
    public function searchWithFilters(string $query, array $filters): Builder
    {
        // Only search-related logic
    }
}

// Different service handles queries
class ProfileQueryService
{
    public function getPopularProfiles(): Collection
    {
        // Only query-related logic
    }
}
```

#### 2. Open/Closed Principle (OCP)
Classes should be open for extension, closed for modification.

#### 3. Liskov Substitution Principle (LSP)
Subtypes should be substitutable for their base types.

#### 4. Interface Segregation Principle (ISP)
Clients shouldn't depend on methods they don't use.

#### 5. Dependency Inversion Principle (DIP)
Depend on abstractions, not concretions.

### KISS Principle (Keep It Simple, Stupid)

- Prefer simple solutions over complex ones
- Avoid over-engineering
- Write readable, maintainable code
- Use descriptive variable/method names

## 🏗️ Architecture

### Models
- Keep models focused on data and relationships
- Move business logic to services
- Use traits for reusable functionality

### Services
- Follow Single Responsibility Principle
- Handle business logic
- Can depend on repositories or other services

### Controllers
- Keep thin and focused on HTTP concerns
- Delegate business logic to services
- Return appropriate responses

## 🧪 Testing

### Running Tests

```bash
# Run all tests
php artisan test

# Run specific test suite
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
php artisan test --testsuite=E2E

# Run specific test file
php artisan test tests/Unit/Models/ProfileTest.php

# Run tests with coverage
php artisan test --coverage
```

### Test Structure

#### Unit Tests
- Test individual classes in isolation
- Mock external dependencies
- Focus on business logic

#### Feature Tests
- Test user-facing features
- May include database interactions
- Test API endpoints

#### E2E Tests
- Test complete user workflows
- Use real browser automation (Playwright)
- Test critical user journeys

### Test Naming Convention

```php
public function test_[method_name]_[expected_behavior](): void
{
    // Test implementation
}
```

Examples:
- `test_user_can_be_created_with_valid_data()`
- `test_profile_search_returns_filtered_results()`
- `test_invalid_email_throws_validation_exception()`

## 🔧 Code Quality Tools

### PHPStan (Static Analysis)
```bash
# Run static analysis
vendor/bin/phpstan analyse

# Run with specific level
vendor/bin/phpstan analyse --level=8
```

### PHP-CS-Fixer (Code Style)
```bash
# Check code style
vendor/bin/php-cs-fixer fix --dry-run

# Fix code style issues
vendor/bin/php-cs-fixer fix
```

### Pre-commit Hooks
Git hooks automatically run before commits:
- PHPStan static analysis
- Code style checks
- Unit tests
- Feature tests

## 📝 Commit Guidelines

### Commit Message Format
```
type: description

[optional body]

[optional footer]
```

### Types
- `test`: Adding or modifying tests
- `spec`: Adding specifications/tests
- `feature`: Adding new features
- `fix`: Fixing bugs
- `refactor`: Refactoring code
- `add`: Adding new code/files
- `update`: Updating existing code
- `remove`: Removing code/files

### Examples
```
test: add unit tests for Profile model
fix: resolve null pointer exception in search service
refactor: extract search logic to dedicated service
feature: implement user profile scraping
```

## 🚨 Bug Fixing with TDD

### Process
1. **Write a failing test** that reproduces the bug
2. **Run the test** to confirm it fails
3. **Fix the bug** with minimal changes
4. **Run the test** to confirm it passes
5. **Run all tests** to ensure no regressions
6. **Refactor** if needed

### Example
```php
public function test_profile_scraped_at_handles_null_values(): void
{
    $profile = new Profile(['scraped_at' => null]);

    // This should not throw an exception
    $result = $profile->wasRecentlyScraped();

    $this->assertFalse($result);
}
```

## 🔄 Refactoring

### When to Refactor
- Code duplication
- Long methods/classes
- Complex conditionals
- Hard to understand code
- Violation of SOLID principles

### Refactoring Steps
1. Ensure all tests pass
2. Make small, incremental changes
3. Run tests after each change
4. Update tests if behavior changes
5. Ensure no regressions

## 📚 Resources

### Recommended Reading
- "Test-Driven Development: By Example" by Kent Beck
- "Clean Code" by Robert C. Martin
- "Refactoring" by Martin Fowler
- "SOLID Principles" by Robert C. Martin

### Laravel Testing
- [Laravel Testing Documentation](https://laravel.com/docs/testing)
- [PHPUnit Documentation](https://phpunit.readthedocs.io/)
- [Laravel Dusk](https://laravel.com/docs/dusk)

### Tools
- [PHPStan](https://phpstan.org/)
- [PHP-CS-Fixer](https://github.com/PHP-CS-Fixer/PHP-CS-Fixer)
- [Larastan](https://github.com/nunomaduro/larastan)

## 🤝 Contributing

1. Follow TDD principles for all changes
2. Write comprehensive tests
3. Ensure all tests pass
4. Follow code style guidelines
5. Update documentation as needed
6. Use descriptive commit messages

Remember: **Quality over quantity**. Write clean, testable, maintainable code that follows established patterns and principles.
