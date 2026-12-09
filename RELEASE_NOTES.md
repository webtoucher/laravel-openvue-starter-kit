# Laravel + OpenVue Starter Kit 1.0.0

The initial release of the Laravel + OpenVue Starter Kit.

## Highlights

- Complete authentication flows powered by Laravel Fortify and Inertia.js: registration, login, password reset, email verification, password confirmation, and profile management.
- Two-factor authentication with TOTP: scannable QR setup, automatic submission of the six-digit code, and recovery codes.
- OpenVue 1.2 components with Tailwind CSS 4 and five ready-to-use theme presets.
- Responsive application shell with configurable layouts, collapsible navigation, and user menu.
- Type-safe frontend: generated TypeScript types, route helpers, shared page props, and paginated data composables.
- Server-side rendering support out of the box.
- DDEV development environment with PHP 8.6, PostgreSQL 18, Node.js 24, and Mailpit.
- GitHub Actions CI for frontend checks, PHP quality, and the test suite.
- Documentation in English, Russian, and Chinese.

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

## Getting started

```bash
ddev start
ddev composer install
cp .env.example .env
ddev artisan key:generate
ddev artisan migrate
ddev npm install
ddev npm run dev
```

## Documentation

Full documentation is available at <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/> in English, Russian, and Chinese.
