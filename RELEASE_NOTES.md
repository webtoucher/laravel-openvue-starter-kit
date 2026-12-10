# Laravel + OpenVue Starter Kit 1.2.0

This release runs Vite as a supervised DDEV daemon and installs Predis only when Redis is enabled.

## Highlights

- Vite starts automatically as a DDEV daemon after `ddev npm install`; no foreground terminal is required.
- New `ddev vite` command with `start`, `stop`, `restart`, and `status` actions; without an argument it shows the daemon status.
- Vite output is available in the web container logs through `ddev logs -s web -f`.
- The daemon waits for `.env` and `node_modules/.bin/vite`, so a fresh DDEV start does not race application setup.
- `ddev composer dev` no longer starts a second Vite process; it runs the queue listener, log viewer, and TypeScript transformer while Vite stays supervised.
- `predis/predis` is no longer a base dependency. `app:install` adds it only when Redis is enabled, and Composer suggests it for manual Redis setups.
- Updated English and Russian documentation with the daemon workflow and troubleshooting steps.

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

## Vite daemon

```bash
ddev vite status
ddev vite start
ddev vite stop
ddev vite restart
ddev logs -s web -f
```

## Installer options

| Option | Description |
| --- | --- |
| `--examples` / `--no-examples` | Install example component pages, routes, and tests |
| `--redis` / `--no-redis` | Configure Redis |
| `--redis-usage=cache,queue,sessions` | Redis features to enable; implies `--redis` |
| `--migrate` / `--no-migrate` | Run database migrations |
| `--force` | Overwrite existing example files and Redis settings |

## Upgrading from 1.1.x

- Merge the `web_extra_daemons` block from `.ddev/config.yaml` and copy `.ddev/commands/web/vite` into the project.
- Stop any foreground `ddev npm run dev` process and run `ddev restart`; check the result with `ddev vite status`.
- If Redis is used with the Predis client, keep `predis/predis` installed or run `composer require predis/predis:^3.0`.

## Notes

- DDEV 1.25.6 or newer is required.
- When Redis is enabled in DDEV, run `ddev restart` afterwards to start the Redis service.
- Existing 1.1.x projects are not updated automatically; review the changes and merge them manually.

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
