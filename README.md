<p align="center">
  <strong>🇬🇧 English</strong> |
  <a href="README.ru.md">🇷🇺 Русский</a>
</p>

# Laravel + OpenVue Starter Kit

## About

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Inertia](https://img.shields.io/badge/Inertia-v3-3068F6?logo=inertia&logoColor=white)](https://inertiajs.com)
[![Vue](https://img.shields.io/badge/Vue-3-42B883?logo=vue.js&logoColor=white)](https://vuejs.org)

A basic authentication starter kit using [Laravel](https://laravel.com/docs/13.x), [Inertia.js](https://inertiajs.com/), [OpenVue](https://openvue.dev/) components, and [Tailwind CSS](https://tailwindcss.com/).

## Documentation

Full documentation is available at <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/>.

## Requirements

- [DDEV](https://ddev.com/) 1.25.6 or newer (with Docker or Podman)
- PHP and Composer 2 on the host for the host unpack flow (any PHP version supported by Composer)

PHP 8.6, PostgreSQL 18, and Node.js 24 run inside DDEV, so no particular PHP version is required on the host.

## Creating a project

Unpack the starter kit with Composer on the host, then install all dependencies inside DDEV:

```bash
composer create-project \
  --no-install --no-scripts --ignore-platform-reqs \
  webtoucher/laravel-openvue-starter-kit my-app
cd my-app
ddev start
cp .env.example .env
ddev composer install
ddev artisan key:generate
ddev artisan app:install
ddev npm install
ddev restart
```

Vite starts automatically as a DDEV daemon once the npm dependencies are installed. Run `ddev restart` after installation so DDEV applies the installer configuration and starts the application, Vite, and any enabled optional services.

Alternatively, if Composer is not installed on the host, let DDEV create the project:

```bash
mkdir my-app && cd my-app
ddev config --project-type=laravel --docroot=public --php-version=8.6 --database=postgres:18
ddev composer create-project webtoucher/laravel-openvue-starter-kit .
ddev restart
ddev artisan app:install
ddev npm install
ddev restart
```

The application is available at `https://<project>.ddev.site`, where `<project>` is the directory name. Mailpit is available at `https://<project>.ddev.site:8026`.

## Optional features

`ddev artisan app:install` prompts for the optional parts. Use flags to skip the prompts, for example in CI:

```bash
ddev artisan app:install --examples --redis --redis-usage=cache,queue --octane --broadcasting --no-migrate --no-interaction
```

| Option | Description |
| --- | --- |
| `--examples` / `--no-examples` | Install example component pages, routes, and tests |
| `--redis` / `--no-redis` | Configure Redis |
| `--redis-usage=cache,queue,sessions` | Redis features to enable; implies `--redis` |
| `--font-subsets=latin,cyrillic` | Inter font subsets to load |
| `--octane` / `--no-octane` | Configure Laravel Octane with RoadRunner |
| `--broadcasting` / `--no-broadcasting` | Configure broadcasting with Laravel Reverb |
| `--migrate` / `--no-migrate` | Run database migrations |
| `--force` | Overwrite existing example files, Redis, Octane, and broadcasting configuration |

Without flags, the installer uses these defaults: no example pages, the `latin` Inter subset, no Redis, no Octane, no broadcasting, and migrations enabled. When Redis, Octane, or broadcasting is enabled in DDEV, run `ddev restart` afterwards to start the Redis service and the Octane and Reverb daemons and to apply the Octane Nginx configuration.

## Feedback

Questions, suggestions, and bug reports are welcome in [GitHub Issues](https://github.com/webtoucher/laravel-openvue-starter-kit/issues).

## Useful commands

npm keeps `App\Enums\Icon` in sync with `@lucide/vue`. If you deploy PHP separately, include the generated `app/Enums/Icon.php` file. Run `ddev artisan icons:generate` to regenerate it manually.

```bash
ddev composer test          # Run the test suite
ddev composer analyse       # Run PHPStan
ddev exec vendor/bin/pint   # Format PHP code
ddev npm run build          # Build frontend assets
ddev npm run typecheck      # TypeScript type checking
ddev npm run lint           # ESLint
ddev vite restart           # Restart Vite (or use start, stop, status)
ddev octane restart         # Restart Octane (or use start, stop, status)
ddev reverb restart         # Restart Reverb (or use start, stop, status)
ddev logs -s web -f         # Follow container logs, including Vite, Octane, and Reverb
```
