---
description: Repository Information Overview
alwaysApply: true
---

# MTS POS System v2 Information

## Summary
A Laravel-based Point of Sale (POS) system with Filament admin panel. Built with Laravel 12, this application manages sales transactions, inventory, customers, discounts, taxes, and staff operations across multiple outlets and companies. The system includes comprehensive models for managing items, categories, modifiers, variants, and associated business rules.

## Structure
- **app/**: Core application code with models, controllers, services, events, jobs, and policies
- **routes/**: Web and API route definitions
- **resources/**: Frontend assets (CSS, JavaScript, Blade views)
- **config/**: Application configuration files for database, cache, mail, auth, queue, and business features
- **database/**: Migrations, factories, and seeders for data management
- **tests/**: Feature and unit tests using Pest PHP
- **public/**: Web-accessible assets and entry point
- **bootstrap/**: Application bootstrap and service provider configuration
- **storage/**: Application runtime storage for files, cache, logs

## Language & Runtime
**Language**: PHP
**Version**: ^8.2
**Framework**: Laravel
**Framework Version**: ^12.0
**Build Tool**: Vite
**Package Manager**: Composer (PHP), npm (Node.js)

## Dependencies
**Main Dependencies**:
- `laravel/framework` (^12.0) - Core framework
- `filament/filament` (^4.0) - Admin panel builder
- `laravel/sanctum` (^4.0) - API token authentication
- `spatie/laravel-permission` (^6.23) - Role and permission management
- `spatie/eloquent-sortable` (^4.5) - Sortable Eloquent models
- `spatie/laravel-enum` (^3.2) - Enum support
- `khsing/world` - World data (countries, regions, cities)
- `husam-tariq/filament-timepicker` - Time picker for Filament
- `malzariey/filament-daterangepicker-filter` - Date range filtering
- `owenvoke/blade-fontawesome` - Font Awesome integration
- `laravel/tinker` (^2.10.1) - Interactive shell

**Development Dependencies**:
- `pestphp/pest` (^4.1) - Modern testing framework
- `pestphp/pest-plugin-laravel` (^4.0) - Laravel integration for Pest
- `laravel/pint` (^1.24) - Code style fixer
- `laravel/sail` (^1.41) - Docker development environment
- `laravel/pail` (^1.2.2) - Log monitoring
- `mockery/mockery` (^1.6) - Mocking library
- `fakerphp/faker` (^1.23) - Fake data generation
- `nunomaduro/collision` (^8.6) - Error display improvement
- `laravel/boost` (^1.7) - Performance optimization

**Frontend Dependencies** (npm):
- `vite` (^7.0.7) - Build tool
- `laravel-vite-plugin` (^2.0.0) - Laravel Vite integration
- `tailwindcss` (^4.1.17) - CSS framework
- `@tailwindcss/vite` (^4.1.17) - Tailwind Vite plugin
- `axios` (^1.11.0) - HTTP client
- `concurrently` (^9.0.1) - Run multiple npm scripts

## Build & Installation
```bash
composer install
npm install
npm run build
php artisan key:generate
php artisan migrate
php artisan db:seed
```

**Development Server**:
```bash
npm run dev
php artisan serve
```

**Scripts Available** (composer.json):
- `composer setup` - Initial setup (install, key generate, migrate, seed)
- `composer dev` - Run dev server (npm dev + artisan serve)
- `composer test` - Run Pest tests

## Testing
**Framework**: Pest PHP
**Test Location**: `tests/` directory
- **Unit Tests**: `tests/Unit/` - Individual unit test files
- **Feature Tests**: `tests/Feature/` - Integration and feature tests
**Configuration**: `phpunit.xml` with testsuites for Unit and Feature tests
**Run Command**:
```bash
composer test
php artisan test
./vendor/bin/pest
```

## Main Files & Resources
**Entry Points**:
- **Web**: `public/index.php` - Main application entry point
- **CLI**: `artisan` - Laravel command line interface
- **Routes**: `routes/web.php` (web routes), `routes/api.php` (API routes)
- **Configuration**: `config/app.php`, `config/auth.php`, `config/permission.php` (role-based access)

**Key Models** (50+ models for POS functionality):
- **Core**: Item, Category, Variant, Modifier, Tax, Discount
- **Sales**: Sale, SaleItem, SaleModifier, Receipt, DeletedSaleItem
- **Inventory**: Inventory, InventoryOutlet, InventoryTransaction
- **Organization**: Company, Outlet, Staff, Shift, Customer, Table, Page
- **Payment**: PaymentType, OutletPaymentType, CashManagement, CashDrawerLog
- **Settings**: ReceiptSetting, PrinterSetting, PrintingLog, PosDevice
- **Access Control**: RoleGroup, OutletRoleGroup, Supplier, Feature, CompanyFeature

**Configuration Files**:
- `.env.example` - Environment template (database, mail, app settings)
- `vite.config.js` - Vite build configuration with Laravel plugin and Tailwind
- `composer.json` - PHP dependencies and scripts
- `package.json` - Node.js dependencies for frontend builds

