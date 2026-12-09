<p align="center">
  <a href="README.md">🇬🇧 English</a> |
  <strong>🇷🇺 Русский</strong> |
  <a href="README.zh.md">🇨🇳 中文</a>
</p>

# Стартовый набор Laravel + OpenVue

## О проекте

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Inertia](https://img.shields.io/badge/Inertia-v3-3068F6?logo=inertia&logoColor=white)](https://inertiajs.com)
[![Vue](https://img.shields.io/badge/Vue-3-42B883?logo=vue.js&logoColor=white)](https://vuejs.org)

Базовый стартовый набор с аутентификацией на [Laravel](https://laravel.com/docs/master), [Inertia.js](https://inertiajs.com/), компонентах [OpenVue](https://openvue.dev/) и [Tailwind CSS](https://tailwindcss.com/).

## Документация

Полная документация доступна по адресу <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/> на английском, русском и китайском языках.

## Требования

- [DDEV](https://ddev.com/) (с Docker или Podman)

Проект использует PHP 8.6 и PostgreSQL 18 в DDEV.

## Начало работы

```bash
ddev start
ddev composer install
cp .env.example .env
ddev artisan key:generate
ddev artisan migrate
ddev npm install
ddev npm run dev
```

Приложение доступно по адресу <https://laravel-openvue-starter-kit.ddev.site>.
Mailpit доступен по адресу <https://laravel-openvue-starter-kit.ddev.site:8026>.

## Полезные команды

```bash
ddev composer test          # Запустить тесты
ddev composer analyse       # Запустить PHPStan
ddev exec vendor/bin/pint   # Форматировать PHP-код
ddev npm run build          # Собрать фронтенд
ddev npm run typecheck      # Проверка типов TypeScript
ddev npm run lint           # ESLint
```
