# HWA E-Commerce -- Agent Reference

Laravel 12 + Filament v4 e-commerce admin panel (PHP 8.2+, Tailwind CSS v4, Vite 7, PHPUnit 11).

## Build & Dev Commands

```bash
composer run setup              # First-time setup (deps, .env, key, migrate, npm)
composer run dev                # Start all services (Laravel, Vite, Queue, Logs)
npm run build                   # Production asset build
```

## Testing

```bash
php artisan test --compact                              # All tests
php artisan test --compact tests/Feature/SomeTest.php   # Single file
php artisan test --compact --filter=test_method_name     # Single test
```

- PHPUnit 11 (not Pest). Test DB: SQLite in-memory.
- Feature tests extend `Tests\TestCase`; unit tests extend `PHPUnit\Framework\TestCase`.
- Use `RefreshDatabase` trait for DB-dependent tests.
- Test method naming: `test_snake_case_description` (not annotations).
- Fake externals: `Http::fake()`, `Bus::fake()`, `Queue::fake()`.
- Use model factories for test data: `Product::factory()->create([...])`.

## Linting

```bash
vendor/bin/pint --dirty         # Format modified files only (run before finalizing)
vendor/bin/pint                 # Format all files
```

No custom `pint.json` -- uses the default Laravel preset (PSR-12).

## Code Style

### PHP Formatting
- PSR-12 (enforced by Laravel Pint).
- 4-space indentation, UTF-8, LF line endings (`.editorconfig`).
- Always use curly braces for control structures, even single-line.
- Negation style: space after `!` -- write `! $value`, not `!$value`.

### Types & Declarations
- Explicit return types and parameter types on all methods.
- Use PHP 8 constructor property promotion with `readonly` where applicable:
  ```php
  public function __construct(private readonly string $accessToken) {}
  ```
- Nullable types with `?` prefix: `?string`, `?array`.
- Use `never` return type for methods that always throw.
- Model `casts()` method (Laravel 12 style), not `$casts` property:
  ```php
  protected function casts(): array
  {
      return ['price' => 'decimal:2', 'last_synced_at' => 'datetime'];
  }
  ```

### PHPDoc
- Use PHPDoc blocks over inline comments.
- `@var list<string>` on `$fillable` and `$hidden` properties.
- `@return array<string, mixed>` for array return generics.
- `@throws` annotations on methods that throw exceptions.
- Trait generics: `/** @use HasFactory<\Database\Factories\ProductFactory> */`

### Imports
- Alphabetical order within the file, no blank-line grouping.
- App namespace imports first, then framework/vendor imports (alphabetical).
  ```php
  use App\Jobs\NotifyProductWebhookJob;
  use App\Models\Product;
  use Illuminate\Support\Facades\Log;
  ```

### Naming Conventions
| Element         | Convention                        | Example                           |
|-----------------|-----------------------------------|-----------------------------------|
| Models          | PascalCase singular               | `Product`, `Setting`              |
| Jobs            | PascalCase verb+noun              | `SyncProductToWhatsApp`           |
| Observers       | `{Model}Observer`                 | `ProductObserver`                 |
| Services        | `{Domain}Service`                 | `WhatsAppCatalogService`          |
| Exceptions      | `{Domain}Exception`               | `WhatsAppApiException`            |
| Filament Resources | `{Model}Resource` in subdirectory | `Products/ProductResource`     |
| Migrations      | `YYYY_MM_DD_HHMMSS_snake_case`    | `create_products_table`           |
| DB columns      | `snake_case`                      | `whatsapp_product_id`             |
| Enum keys       | TitleCase                         | `FavoritePerson`, `Monthly`       |
| Test methods    | `test_snake_case`                 | `test_job_sends_post_request`     |

### Error Handling
- Try/catch with specific exception types (not bare `Exception`).
- Guard clauses with early returns before main logic.
- Log with structured context arrays: `Log::error('Failed sync', ['product_id' => $id])`.
- Jobs: retry on non-final attempts, fail gracefully on final attempt.

### Patterns
- Named arguments for clarity: `dispatch($product, isUpdate: true)`.
- Prefer `Model::query()` over `DB::` facade.
- Prevent N+1 with eager loading.
- Create factories when creating new models.
- Use Form Request classes for validation (not inline).
- Use `config()` helper, never `env()` outside config files.

## Architecture

### Key Directories
```
app/Filament/Resources/     # Filament CRUD resources (auto-discovered)
app/Filament/Pages/         # Filament custom pages (auto-discovered)
app/Http/Integrations/      # Saloon HTTP API connectors (WhatsApp)
app/Jobs/                   # Queued jobs (webhook, sync, image processing)
app/Models/                 # Eloquent models
app/Observers/              # Model lifecycle observers
app/Services/               # Business logic services
plans/                      # Feature implementation plans (markdown)
```

### Laravel 12 Structure
- Middleware: `bootstrap/app.php` (not Kernel).
- Providers: `bootstrap/providers.php`.
- Routes: `routes/web.php` (minimal -- nearly everything is in Filament admin).

### Filament v4
- Panel config: `app/Providers/Filament/AdminPanelProvider.php` (path: `/admin`, color: Amber).
- Form type hint is `Schema` (not `Form`): `public static function form(Schema $schema): Schema`.
- Key namespaces:
  - Fields: `Filament\Forms\Components\`
  - Layout: `Filament\Schemas\Components\`
  - Utilities: `Filament\Schemas\Components\Utilities\` (`Get`, `Set`)
  - Actions: `Filament\Actions\`
  - Icons: `Filament\Support\Icons\Heroicon` enum
- Navigation icons use `Heroicon` enum: `Heroicon::OutlinedShoppingBag`.
- Match expressions for conditional icon/color mapping.
- Spatie MediaLibrary integration for file uploads.

### Migrations
- Anonymous class syntax: `return new class extends Migration`.
- Define both `up()` and `down()` with `:void` return type.
- Use `->after('column')` for column placement in alter migrations.
- Add explicit indexes where needed.

### Queue Architecture
- Redis-backed queues monitored by Laravel Horizon.
- All external operations are queued (WhatsApp sync, webhooks, image processing, Excel import).
- WhatsApp credentials stored in DB `settings` table (singleton pattern), not in config files.
