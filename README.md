<p align="center">
  <strong>🇬🇧 English</strong> |
  <a href="README.ru.md">🇷🇺 Русский</a> |
  <a href="README.zh.md">🇨🇳 中文</a>
</p>

# Laravel + OpenVue Starter Kit

## About

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Inertia](https://img.shields.io/badge/Inertia-v3-3068F6?logo=inertia&logoColor=white)](https://inertiajs.com)
[![Vue](https://img.shields.io/badge/Vue-3-42B883?logo=vue.js&logoColor=white)](https://vuejs.org)

A basic authentication starter kit using [Laravel](https://laravel.com/docs/master), [Inertia.js](https://inertiajs.com/), [OpenVue](https://openvue.dev/) components, and [Tailwind CSS](https://tailwindcss.com/).

## Documentation

Full documentation is available at <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/> in English, Russian, and Chinese.

## Requirements

- [DDEV](https://ddev.com/) (with Docker or Podman)

The project runs PHP 8.6 and PostgreSQL 18 in DDEV.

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

The application is available at <https://laravel-openvue-starter-kit.ddev.site>.
Mailpit is available at <https://laravel-openvue-starter-kit.ddev.site:8026>.

## Useful commands

```bash
ddev composer test          # Run the test suite
ddev composer analyse       # Run PHPStan
ddev exec vendor/bin/pint   # Format PHP code
ddev npm run build          # Build frontend assets
ddev npm run typecheck      # TypeScript type checking
ddev npm run lint           # ESLint
```
