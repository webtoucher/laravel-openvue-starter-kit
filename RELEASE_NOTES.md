# Laravel + OpenVue Starter Kit 1.1.2

This release adds optional feature installation and makes the starter kit available through Composer and Packagist.

## Highlights

- Interactive `app:install` command for optional example pages, Redis, and database migrations.
- Flag-based installation for CI: `--examples`, `--redis`, `--redis-usage`, `--migrate`, `--no-interaction`, and `--force`.
- Optional example component pages with routes, navigation entry, and feature tests.
- Optional Redis integration through Predis, including a DDEV compose file.
- `composer create-project` support with dependencies installed inside DDEV; no PHP 8.6 requirement on the host.
- DDEV project name and hostname are derived from the project directory, so the starter kit works under any directory name.
- Database migrations are no longer run automatically during `create-project`; `app:install` handles them.
- Updated English and Russian documentation with installation flows and installer options.
- Questions, suggestions, and bug reports are collected in GitHub Issues.

## Installation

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
ddev npm run dev
```

Alternatively, create the project entirely with DDEV:

```bash
mkdir my-app && cd my-app
ddev config --project-type=laravel --docroot=public --php-version=8.6 --database=postgres:18
ddev composer create-project webtoucher/laravel-openvue-starter-kit .
ddev restart
ddev artisan app:install
ddev npm install
ddev npm run dev
```

## Installer options

| Option | Description |
| --- | --- |
| `--examples` / `--no-examples` | Install example component pages, routes, and tests |
| `--redis` / `--no-redis` | Configure Redis |
| `--redis-usage=cache,queue,sessions` | Redis features to enable; implies `--redis` |
| `--migrate` / `--no-migrate` | Run database migrations |
| `--force` | Overwrite existing example files and Redis settings |

## Notes

- DDEV 1.25.6 or newer is required.
- When Redis is enabled in DDEV, run `ddev restart` afterwards to start the Redis service.
- Existing 1.0.0 projects are not updated automatically; review the changes and merge them manually.

## Stack

- Laravel 13
- Inertia.js 3
- Vue 3
- OpenVue 1.2
- Tailwind CSS 4
- PostgreSQL 18
- PHP 8.6
- Node.js 24
- DDEV

## Documentation

Full documentation is available at <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/> in English and Russian.
