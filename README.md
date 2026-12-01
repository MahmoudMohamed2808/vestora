# Vestora

Multi-branch clothing retail ERP built on Laravel 13, Filament 5 and Livewire 4. One installation per client.

## Stack

| Concern | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.5 |
| Frontend and auth | Livewire 4 + Flux starter kit, Fortify |
| Admin panel | Filament 5 |
| Media | spatie/laravel-medialibrary + Filament plugin |
| Tags | spatie/laravel-tags + Filament plugin |
| Roles and permissions | spatie/laravel-permission + Filament Shield |
| Audit log | spatie/laravel-activitylog |
| Tests | Pest |
| Database | SQLite (development and tests) |

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

The default `.env.example` uses SQLite. Create the database file once if it does not exist:

```bash
touch database/database.sqlite
```

Time zone is `Africa/Cairo`; the available locales are English and Arabic.

## Running

```bash
composer run dev
```

This starts the app, queue listener and Vite. Alternatively:

```bash
php artisan serve
npm run dev
```

- Admin panel: `/admin`
- Login and registration: `/login`, `/register`

## Checks

```bash
composer lint      # Pint, fixes style
composer analyse   # Larastan / PHPStan
composer test      # Pint check, PHPStan and Pest
```

Run a single test file with `php artisan test --compact tests/Feature/SomeTest.php`.

## Design documents

The source of truth lives in `docs/` and must be read before coding:

- `docs/features.md`
- `docs/schema.md`
- `docs/models.md`
- `docs/services.md`
- `docs/filament-resources.md`
- `docs/public-pages.md`
- `docs/implementation-prompts.md`

Business logic belongs in `app/Services`. Models hold relations, casts, scopes and accessors only. Only `StockService` writes stock tables, and only `CostingService` writes average cost and cost adjustments.
