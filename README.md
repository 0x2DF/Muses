<p align="center">
  <img src="docs/banner.webp" alt="Muses: your projects and services, gathered in one place" width="100%">
</p>

<p align="center">
  <a href="https://github.com/0x2DF/Muses/actions/workflows/tests.yml"><img alt="CI" src="https://img.shields.io/github/actions/workflow/status/0x2DF/Muses/tests.yml?branch=master&style=for-the-badge&label=CI"></a>
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-ff2d20?style=for-the-badge&logo=laravel&logoColor=white">
  <img alt="PHP 8.4" src="https://img.shields.io/badge/PHP-8.4-777bb4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Livewire 4" src="https://img.shields.io/badge/Livewire-4-fb70a9?style=for-the-badge&logo=livewire&logoColor=white">
  <img alt="Tailwind 4" src="https://img.shields.io/badge/Tailwind-4-06b6d4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  <img alt="SQLite" src="https://img.shields.io/badge/SQLite-3-003b57?style=for-the-badge&logo=sqlite&logoColor=white">
</p>

<p align="center">
  <b>A personal landing page for your projects and the services you run.</b><br>
  Show off what you have built, see which services are up and open them from one place.<br>
  An admin area manages everything, and only devices you allow can reach the site.
</p>

<p align="center">
  <a href="#features">Features</a> ·
  <a href="#setup">Setup</a> ·
  <a href="#development">Development</a> ·
  <a href="#under-the-hood">Under the hood</a>
</p>

## Features

| Feature | What it does |
| --- | --- |
| **Projects** | A carousel of projects, each with a description, screenshots and links to the site and its source |
| **Services** | The services you run, grouped by category, as a list, a web around the server or a board |
| **Live status** | Shows which services are online, checked again every 30 seconds |
| **Search** | Find a service by typing, or show only those online or offline |
| **Popups** | Each service opens a text popup, an image carousel or a gallery |
| **Admin** | Manage projects, services, categories, users and devices |
| **Device allow list** | Only listed IP addresses and ranges get in; everything else is refused |
| **Sign-in** | Passwords, two-factor authentication and passkeys. There is no sign-up screen |

## Setup

Needs PHP 8.4 or newer, Composer and Node 22.18 or newer.

### 1. Install

```powershell
composer install
```

```powershell
npm install
```

### 2. Settings

```powershell
Copy-Item .env.example .env
```

```powershell
php artisan key:generate
```

The defaults use SQLite, so there is no database server to set up.

### 3. Database and files

```powershell
php artisan migrate --seed
```

```powershell
php artisan storage:link
```

Outside production, seeding creates an administrator: `admin@example.com` with the password `password`. In production it does nothing, so create the first administrator yourself.

Seeders for projects and services, and their images, are gitignored because they hold real data. `DatabaseSeeder` runs them when they are there and skips them when they are not.

### 4. Allow other devices

At first only the PC running the app can reach it. Add other devices under `/admin/devices`, as a single address or a range such as `192.168.1.0/24`.

Then set `APP_URL` in `.env` to this PC's address, such as `http://192.168.1.10:8000`, [build the assets](#running-without-vite) and start the server so that it listens on your network:

```powershell
php artisan serve --host=0.0.0.0
```

## Development

```powershell
composer run dev
```

This starts the PHP server and Vite, which serves the CSS and JavaScript and picks up your changes as you edit. Stop it with Ctrl+C.

Open <http://localhost:8000>. The admin area is at `/admin`.

The tests also check formatting and types:

```powershell
composer test
```

## Running without Vite

To use the app rather than work on it, build the assets once and start only PHP:

```powershell
npm run build
```

```powershell
php artisan serve
```

Build again after changing anything in `resources`. If the page has no styling, delete `public/hot`, which Vite can leave behind when it is killed.

## Under the hood

```mermaid
flowchart LR
    Browser["Allowed device"] --> App["Laravel: landing page and admin"]
    App --> DB[(SQLite)]
    App -->|"is the port open?"| Services["Your services"]
```

| Layer | Technology |
| --- | --- |
| Back end | Laravel 13, Fortify for sign-in |
| Front end | Livewire 4, Alpine, Tailwind 4 |
| Admin UI | Flux UI |
| Database | SQLite by default |
| Tests | Pest, Larastan, Pint |

| Path | What lives there |
| --- | --- |
| [`app`](app) | Models, middleware and the status check |
| [`resources/views/components/landing`](resources/views/components/landing) | The projects and services sections |
| [`resources/views/pages/admin`](resources/views/pages/admin) | The admin screens |
| [`database`](database) | Migrations, factories and seeders |
| [`tests`](tests) | Feature and unit tests |

- **Blocked devices get nothing.** The allow list is checked before a session starts.
- **This PC cannot be locked out.** The localhost entries cannot be deleted.
- **Status checks are cached** for 20 seconds, so visitors cannot make the server probe faster.
