# HWA E-Commerce Project

This is a Laravel-based e-commerce application with an admin panel powered by Filament v4.

## Project Overview

- **Framework**: Laravel 12 (PHP 8.2+)
- **Admin Panel**: Filament v4 (Server-Driven UI framework)
- **Frontend Styling**: Tailwind CSS v4
- **Build Tool**: Vite
- **Testing**: PHPUnit 11
- **Database**: MySQL (default), SQLite for testing

## Technology Stack

| Component | Version | Purpose |
|-----------|---------|---------|
| PHP | ^8.2 | Backend language |
| Laravel Framework | ^12.0 | Web application framework |
| Filament | ^4.0 | Admin panel / Server-Driven UI |
| Livewire | ^3.0 | Dynamic UI components (Filament dependency) |
| Tailwind CSS | ^4.0 | CSS framework |
| Vite | ^7.0 | Asset bundler |
| PHPUnit | ^11.5 | Testing framework |
| Laravel Pint | ^1.24 | Code formatting |

## Directory Structure

```
├── app/
│   ├── Filament/               # Filament resources, pages, widgets (auto-discovered)
│   ├── Http/Controllers/       # HTTP controllers
│   ├── Models/                 # Eloquent models
│   └── Providers/              # Service providers
│       └── Filament/
│           └── AdminPanelProvider.php  # Filament panel configuration
├── bootstrap/
│   ├── app.php                 # Application configuration (middleware, routing, exceptions)
│   └── providers.php           # Service provider registration
├── config/                     # Laravel configuration files
├── database/
│   ├── factories/              # Model factories for testing
│   ├── migrations/             # Database migrations
│   └── seeders/                # Database seeders
├── plans/                      # Implementation plans (feature documentation)
├── public/                     # Web server document root
├── resources/
│   ├── css/app.css             # Tailwind CSS entry point
│   ├── js/app.js               # JavaScript entry point
│   └── views/                  # Blade templates
├── routes/
│   ├── console.php             # Console command definitions
│   └── web.php                 # Web routes
├── storage/                    # Storage (logs, cache, uploads)
├── tests/
│   ├── Feature/                # Feature tests
│   └── Unit/                   # Unit tests
├── .claude/skills/             # Project-specific Claude skills
├── composer.json               # PHP dependencies
├── package.json                # Node.js dependencies
└── vite.config.js              # Vite configuration
```

## Build & Development Commands

### Initial Setup
```bash
composer run setup
```
Runs: install deps, create .env, generate key, migrate, install npm deps, build assets.

### Development Server
```bash
# Start all services concurrently (Laravel, Vite, Queue worker, Logs)
composer run dev

# Or individually:
php artisan serve          # Laravel server only
npm run dev                # Vite dev server only
```

### Production Build
```bash
npm run build
```

### Testing
```bash
# Run all tests
php artisan test --compact

# Run specific test file
php artisan test --compact tests/Feature/ExampleTest.php

# Run specific test by name
php artisan test --compact --filter=testName
```

### Code Quality
```bash
# Run Pint on modified files only (do this before finalizing changes)
vendor/bin/pint --dirty

# Run Pint on all files
vendor/bin/pint
```

### Database
```bash
php artisan migrate          # Run migrations
php artisan migrate:fresh    # Reset and re-run migrations
php artisan db:seed          # Run seeders
```

### Artisan Commands
```bash
# List all available commands
php artisan list

# Create common files
php artisan make:model ModelName --factory --migration
php artisan make:controller ControllerName
php artisan make:test TestName              # Feature test
php artisan make:test TestName --unit       # Unit test
php artisan make:class ClassName            # Generic PHP class
```

### Filament-specific Commands
```bash
# Create Filament resources (auto-detected by AdminPanelProvider)
php artisan make:filament-resource ResourceName
php artisan make:filament-page PageName
php artisan make:filament-widget WidgetName
```

## Code Style Guidelines

### PHP
- Always use curly braces for control structures (even single-line)
- Use PHP 8 constructor property promotion
- Always declare explicit return types and parameter types
- Use PHPDoc blocks over inline comments
- Enum keys should be TitleCase (e.g., `FavoritePerson`, `Monthly`)
- Follow PSR-12 conventions (enforced by Laravel Pint)

### Examples

**Constructor Property Promotion:**
```php
public function __construct(public GitHub $github) { }
```

**Explicit Types:**
```php
protected function isAccessible(User $user, ?string $path = null): bool
{
    // ...
}
```

**Model Casts (Laravel 12 style):**
```php
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
```

### Tailwind CSS
- Use Tailwind CSS v4 syntax (`@import 'tailwindcss'` in CSS)
- Use `@source` directives for template scanning
- Follow utility-first approach

## Testing Strategy

- **Framework**: PHPUnit 11 (not Pest)
- **Test Types**:
  - Unit tests: `tests/Unit/` - isolated component testing
  - Feature tests: `tests/Feature/` - HTTP/endpoint testing
- **Configuration**: `phpunit.xml`
- **Test Database**: SQLite in-memory (`:memory:`)
- **Factories**: Use model factories for test data creation
- **Filament Testing**: Use `livewire()` or `Livewire::test()` for panel tests

### Writing Tests
```bash
# Create test files
php artisan make:test FeatureTestName        # Feature test
php artisan make:test UnitTestName --unit    # Unit test
```

### Test Patterns

**Basic Feature Test:**
```php
public function test_the_application_returns_a_successful_response(): void
{
    $response = $this->get('/');
    $response->assertStatus(200);
}
```

**Using Factories:**
```php
$user = User::factory()->create();
```

## Key Architecture Conventions

### Laravel 12 Structure
- Middleware registration: `bootstrap/app.php` (not `app/Http/Kernel.php`)
- Console commands: `routes/console.php` or `app/Console/Commands/` (auto-discovered)
- Service providers: `bootstrap/providers.php`
- Routing configuration: `bootstrap/app.php`

### Configuration
- Use `config()` helper, never `env()` outside config files
- Environment variables only in config files

### Database
- Use Eloquent relationships with return type hints
- Avoid `DB::`; prefer `Model::query()`
- Prevent N+1 with eager loading
- Create factories when creating new models

### Controllers & Validation
- Create Form Request classes for validation (not inline)
- Check sibling Form Requests for rule format conventions

### Authentication
- Default auth uses session-based authentication
- Filament has separate auth at `/admin/login`

### Filament Admin Panel

**Configuration**: `app/Providers/Filament/AdminPanelProvider.php`

**Key Settings:**
- URL path: `/admin`
- Primary color: Amber
- Auto-discovers resources from `app/Filament/Resources`
- Auto-discovers pages from `app/Filament/Pages`
- Auto-discovers widgets from `app/Filament/Widgets`

**Common Patterns:**

```php
// Form field with conditional visibility
use Filament\Schemas\Components\Utilities\Get;

Select::make('type')
    ->options(CompanyType::class)
    ->required()
    ->live(),

TextInput::make('company_name')
    ->required()
    ->visible(fn (Get $get): bool => $get('type') === 'business'),

// Computed table column
TextColumn::make('full_name')
    ->state(fn (User $record): string => "{$record->first_name} {$record->last_name}"),

// Action with modal form
Action::make('updateEmail')
    ->form([
        TextInput::make('email')->email()->required(),
    ])
    ->action(fn (array $data, User $record): void => $record->update($data)),
```

**Namespace Reference:**
- Form fields: `Filament\Forms\Components\`
- Infolist entries: `Filament\Infolists\Components\`
- Layout components: `Filament\Schemas\Components\`
- Schema utilities: `Filament\Schemas\Components\Utilities\`
- Actions: `Filament\Actions\`
- Icons: `Filament\Support\Icons\Heroicon` enum

## Environment Configuration

Key `.env` variables:
```env
APP_NAME=Laravel
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hwa_ecommerce
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

## Security Considerations

- Encrypt cookies and sessions enabled by default
- CSRF protection on all forms
- Password hashing with bcrypt (12 rounds default)
- Filament uses separate authentication middleware
- File visibility defaults to `private` (use `->visibility('public')` when needed)

## Deployment Notes

1. Run `composer install --no-dev --optimize-autoloader` in production
2. Run `npm run build` to generate production assets
3. Set `APP_ENV=production` and `APP_DEBUG=false`
4. Run `php artisan config:cache` and `php artisan route:cache`
5. Ensure `storage/` and `bootstrap/cache/` are writable

## Additional Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Filament Documentation](https://filamentphp.com/docs)
- [Tailwind CSS v4 Documentation](https://tailwindcss.com/docs)
- Project plans in `plans/` directory for feature specifications
