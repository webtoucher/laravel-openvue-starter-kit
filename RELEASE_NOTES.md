# Laravel + OpenVue Starter Kit 1.5.0

This release adds configurable Inter font subsets during installation, disables font preloading in development, and fixes the CI test environment outside DDEV.

## Highlights

- `app:install` lets you choose Inter font subsets interactively or through `--font-subsets=latin,cyrillic`; the default remains `latin`, and existing projects can set `STARTER_KIT_FONT_SUBSETS` in `.env`.
- Font preload hints are generated only in production builds, avoiding unused-preload warnings in development.
- The GitHub Actions tests workflow sets `DDEV_PROJECT`, so environment preparation succeeds outside DDEV.
- DDEV Octane Nginx configuration preserves the forwarded HTTPS scheme and port, preventing mixed-content requests.
- The Vue root uses SSR hydration only when server-rendered markup is present, avoiding hydration warnings without SSR.
- Vite pre-bundles OpenVue components and theme presets in development, preventing full page reloads and interrupted Inertia transitions on first page visits.
- `app:broadcast message` supports an optional toast severity through `--severity` or the `severity` payload field with `success`, `info`, `warn`, `error`, `secondary`, and `contrast` values; the default is `info`.
- Optional broadcasting through `app:install`, including interactive selection and `--broadcasting` / `--no-broadcasting` flags.
- Built-in server commands for all connected clients, all tabs of one browser, or a single tab:
  - `message` shows a toast with a title, text, and optional severity.
  - `kick` logs the target user out and redirects them to the login page.
- New `/broadcasting` page that shows the browser and tab IDs, example commands, and received commands in real time.
- `app:broadcast` command with `--global`, `--browser`, `--tab`, and `--payload` options; `message` also accepts `--title`, `--text`, and `--severity`.
- Signed browser cookie and per-tab token authorization for private browser and tab channels, without requiring an authenticated user for channel authorization.
- Laravel Echo and Pusher JS integration through the `useBroadcasting` composable.
- In DDEV, Reverb runs as a supervised web extra daemon next to Vite and Octane, with HTTPS port `8082` and a new `ddev reverb` command with `start`, `stop`, `restart`, and `status` actions.
- `--force` overwrites existing example files, Redis, Octane, and broadcasting configuration.
- Updated installation documentation to mention `ddev restart`, and English and Russian broadcasting documentation with toast severity, setup, commands, and production notes.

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

## Broadcasting

Open `/broadcasting` in each client to connect and find its browser and tab IDs.

```bash
ddev artisan app:broadcast ping
ddev artisan app:broadcast highlight --browser=<browser-id>
ddev artisan app:broadcast focus --tab=<tab-id>

ddev artisan app:broadcast message --title="Maintenance" --text="The application will restart shortly." --severity=warn --browser=<browser-id>
ddev artisan app:broadcast kick --tab=<tab-id>
```

Without a target option, a command is sent to all connected clients. The `message` command also accepts title, text, and severity in the JSON payload with `--payload='{"title":"...","text":"...","severity":"info"}'`.

```bash
ddev reverb status
ddev reverb start
ddev reverb stop
ddev reverb restart
ddev logs -s web -f
```

## Installer options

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

## Upgrading from 1.3.x

- To enable broadcasting in an existing project, run `ddev artisan app:install --broadcasting` (or select it during `ddev artisan app:install`), then run `ddev restart`.
- The installer adds Laravel Reverb, Laravel Echo, and Pusher JS dependencies, broadcasting configuration and routes, the broadcasting page, the `app:broadcast` command, the `ServerCommand` event, and the `useBroadcasting` composable.
- In DDEV, the installer also adds the Reverb daemon, the exposed HTTPS port, and the `ddev reverb` command.
- Use `--force` only if you want to overwrite existing broadcasting files and configuration.
- Existing 1.3.x projects are not updated automatically; review the changes and merge them manually.

## Notes

- DDEV 1.25.6 or newer is required.
- The default Inter subset is `latin`; set `STARTER_KIT_FONT_SUBSETS` to load additional subsets such as `cyrillic`.
- When Redis, Octane, or broadcasting is enabled in DDEV, run `ddev restart` afterwards.
- Commands are delivered only while the broadcasting page is open; received commands are not stored.
- The `message` toast severity defaults to `info` when omitted.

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
