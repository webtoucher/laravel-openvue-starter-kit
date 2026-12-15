# Laravel + OpenVue Starter Kit 1.3.0

This release adds optional Laravel Octane support with RoadRunner and fixes tracking of files installed by `app:install`.

## Highlights

- Optional Laravel Octane with RoadRunner through `app:install`, including interactive selection and `--octane` / `--no-octane` flags.
- In DDEV, Octane runs as a supervised web extra daemon next to Vite, with `--watch --poll` reloading and a project-owned Nginx configuration that serves static files directly and proxies dynamic requests to RoadRunner.
- New `ddev octane` command with `start`, `stop`, `restart`, and `status` actions; without an argument it shows the daemon status.
- Octane output is available in the web container logs through `ddev logs -s web -f`.
- The installer downloads the RoadRunner binary to `rr`, sets `OCTANE_SERVER=roadrunner`, and ignores `rr` and `.rr.yaml` in generated projects.
- `--force` overwrites existing example files, Redis settings, and Octane configuration.
- Installed example pages, example routes and tests, and the Redis compose file are no longer ignored by Git in generated projects.
- Updated English and Russian documentation with Octane commands and production notes.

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

## Octane

```bash
ddev octane status
ddev octane start
ddev octane stop
ddev octane restart
ddev logs -s web -f
```

## Installer options

| Option | Description |
| --- | --- |
| `--examples` / `--no-examples` | Install example component pages, routes, and tests |
| `--redis` / `--no-redis` | Configure Redis |
| `--redis-usage=cache,queue,sessions` | Redis features to enable; implies `--redis` |
| `--octane` / `--no-octane` | Configure Laravel Octane with RoadRunner |
| `--migrate` / `--no-migrate` | Run database migrations |
| `--force` | Overwrite existing example files, Redis, and Octane configuration |

## Upgrading from 1.2.x

- To enable Octane in an existing project, run `ddev artisan app:install --octane` (or select it during `ddev artisan app:install`), then run `ddev restart`.
- The installer adds the Octane daemon and Nginx configuration in `.ddev`, the `ddev octane` command, and the RoadRunner binary. Use `--force` only if you want to overwrite an existing custom Nginx configuration.
- Remove the installed-file entries from `.gitignore` if you want Git to track example pages, example tests, and the Redis compose file.
- Existing 1.2.x projects are not updated automatically; review the changes and merge them manually.

## Notes

- DDEV 1.25.6 or newer is required.
- When Redis or Octane is enabled in DDEV, run `ddev restart` afterwards.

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

## Documentation

Full documentation is available at <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/> in English and Russian.
