# Muses

A personal landing page that showcases projects and services, with an admin area to manage them.

Built with Laravel 13, Livewire 4, Flux UI, Tailwind 4 and Alpine.

## Setup

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

## Run

```powershell
composer run dev
```

Open http://localhost:8000. The admin area is at `/admin`.

Other seeders and their images in `database/seeders/` are gitignored because they hold real data. `DatabaseSeeder` runs them when they are there and skips them when they are not.

The seeder creates a local admin user (`admin@example.com`). It does nothing in production, so create the first admin there yourself.

## Test

```powershell
php artisan test
```

## Build assets

```powershell
npm run build
```
