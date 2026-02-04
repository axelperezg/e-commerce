# Plan: Companies and Products Catalog

*IMPORTANT:* As you complete each task below, update this file to mark checkboxes as done - [x] for real-time progress tracking.

## Overview

Create a Filament admin panel with CRUD for Companies and their Product Catalog. Each Company has a name and JSON credentials field. Products belong to a Company and have: name, description, price, SKU, stock quantity, and image.

**Image Handling:** Uses [filament-spatie-media-library](https://filamentphp.com/plugins/filament-spatie-media-library) plugin for product images.

## Database Schema

### companies table
- id (primary)
- name (string)
- credentials (json, nullable) - internal use only
- timestamps

### products table
- id (primary)
- company_id (foreign key to companies)
- name (string)
- description (text, nullable)
- price (decimal)
- sku (string, unique)
- stock (integer, default 0)
- timestamps

**Media:** Uses spatie/laravel-medialibrary for product images (stored in `products` media collection)

## Implementation Phases

### Phase 1: Install Dependencies
- [x] Install `filament-spatie-media-library` plugin: `composer require filament/spatie-laravel-media-library-plugin`
- [x] Install `spatie/laravel-medialibrary` if not already included
- [x] Publish and run media library migrations

### Phase 2: Database
- [x] Create migration for companies table
- [x] Create migration for products table
- [x] Run migrations

### Phase 3: Models
- [x] Create Company model with factory and seeder
- [x] Create Product model with factory and seeder
- [x] Define Company -> Products relationship (hasMany)
- [x] Define Product -> Company relationship (belongsTo)
- [x] Add `InteractsWithMedia` trait to Product model
- [x] Register `products` media collection in Product model

### Phase 4: Filament Resources
- [x] Create CompanyResource with CRUD
  - Form: name (required), credentials (KeyValue editor)
  - Table: name, products count, created_at
- [x] Create ProductResource with CRUD
  - Form: company_id (Select), name, description, price, sku, stock, image (SpatieMediaLibraryFileUpload)
  - Table: image thumbnail, company, name, price, stock

### Phase 5: Navigation
- [x] Configure CompanyResource navigation (top level item with BuildingOffice icon, sort: 1)
- [x] Configure ProductResource navigation (top level item with ShoppingBag icon, sort: 2)

### Phase 6: Testing
- [x] Run pint for code formatting
- [x] Run test suite

## Files Created/Modified

### Models
- `app/Models/Company.php` - Model with HasFactory, fillable, casts, products relationship
- `app/Models/Product.php` - Model with HasFactory, InteractsWithMedia, fillable, company relationship, media collection

### Factories
- `database/factories/CompanyFactory.php`
- `database/factories/ProductFactory.php`

### Migrations
- `database/migrations/2026_02_03_234017_create_companies_table.php`
- `database/migrations/2026_02_03_234024_create_products_table.php`

### Filament Resources
- `app/Filament/Resources/Companies/CompanyResource.php`
- `app/Filament/Resources/Companies/Schemas/CompanyForm.php`
- `app/Filament/Resources/Companies/Tables/CompaniesTable.php`
- `app/Filament/Resources/Companies/Pages/ListCompanies.php`
- `app/Filament/Resources/Companies/Pages/CreateCompany.php`
- `app/Filament/Resources/Companies/Pages/EditCompany.php`
- `app/Filament/Resources/Products/ProductResource.php`
- `app/Filament/Resources/Products/Schemas/ProductForm.php`
- `app/Filament/Resources/Products/Tables/ProductsTable.php`
- `app/Filament/Resources/Products/Pages/ListProducts.php`
- `app/Filament/Resources/Products/Pages/CreateProduct.php`
- `app/Filament/Resources/Products/Pages/EditProduct.php`

## Access URLs

- Admin Panel: `/admin`
- Companies: `/admin/companies`
- Products: `/admin/products`
