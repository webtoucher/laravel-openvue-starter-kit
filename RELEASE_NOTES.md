# Laravel + OpenVue Starter Kit 1.6.0

This release adds automatic Lucide icon synchronization and reusable helpers for Eloquent models and factories.

## Highlights

- npm generates `App\Enums\Icon` from the installed `@lucide/vue` exports. Run `ddev artisan icons:generate` to regenerate it manually. Include `app/Enums/Icon.php` in deployments that build frontend assets separately.
- The `WithIcon` trait reads icons as enum cases and falls back to the model’s default icon for missing or unknown values.
- The `CreatedAfter` factory trait keeps generated creation dates at or after the parent’s creation date.
- Eloquent strict mode is enabled outside production.

## Production password policy

The default password rule now requires at least 9 characters, down from 12. It still requires mixed case, numbers and symbols. The compromised-password check has been removed.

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
```

Vite starts automatically once the npm dependencies are installed.

Alternatively, create the project entirely with DDEV:

```bash
mkdir my-app && cd my-app
ddev config --project-type=laravel --docroot=public --php-version=8.6 --database=postgres:18
ddev composer create-project webtoucher/laravel-openvue-starter-kit .
ddev restart
ddev artisan app:install
ddev npm install
```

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
- RoadRunner (optional, Laravel Octane)
- Laravel Reverb (optional, broadcasting)

## Documentation

Full documentation is available at <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/> in English and Russian.
