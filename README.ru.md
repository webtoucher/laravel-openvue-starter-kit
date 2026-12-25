<p align="center">
  <a href="README.md">🇬🇧 English</a> |
  <strong>🇷🇺 Русский</strong>
</p>

# Стартовый набор Laravel + OpenVue

## О проекте

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Inertia](https://img.shields.io/badge/Inertia-v3-3068F6?logo=inertia&logoColor=white)](https://inertiajs.com)
[![Vue](https://img.shields.io/badge/Vue-3-42B883?logo=vue.js&logoColor=white)](https://vuejs.org)

Базовый стартовый набор с аутентификацией на [Laravel](https://laravel.com/docs/13.x), [Inertia.js](https://inertiajs.com/), компонентах [OpenVue](https://openvue.dev/) и [Tailwind CSS](https://tailwindcss.com/).

## Документация

Полная документация доступна по адресу <https://webtoucher.github.io/laravel-openvue-starter-kit-docs/>.

## Требования

- [DDEV](https://ddev.com/) 1.25.6 или новее (с Docker или Podman)
- PHP и Composer 2 на хосте для распаковки на хосте (подойдёт любая версия PHP, поддерживаемая Composer)

PHP 8.6, PostgreSQL 18 и Node.js 24 работают внутри DDEV, поэтому конкретная версия PHP на хосте не требуется.

## Создание проекта

Распакуйте стартовый набор через Composer на хосте, а затем установите зависимости внутри DDEV:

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

Vite запускается автоматически как демон DDEV после установки npm-зависимостей. После установки выполните `ddev restart`, чтобы DDEV применил конфигурацию установщика и запустил приложение, Vite и включённые дополнительные сервисы.

Если Composer на хосте не установлен, создайте проект средствами DDEV:

```bash
mkdir my-app && cd my-app
ddev config --project-type=laravel --docroot=public --php-version=8.6 --database=postgres:18
ddev composer create-project webtoucher/laravel-openvue-starter-kit .
ddev restart
ddev artisan app:install
ddev npm install
ddev restart
```

Приложение доступно по адресу `https://<project>.ddev.site`, где `<project>` — имя каталога. Mailpit доступен по адресу `https://<project>.ddev.site:8026`.

## Дополнительные возможности

Команда `ddev artisan app:install` спрашивает, какие необязательные части включить. Чтобы пропустить вопросы, используйте флаги, например в CI:

```bash
ddev artisan app:install --examples --redis --redis-usage=cache,queue --octane --broadcasting --no-migrate --no-interaction
```

| Параметр | Описание |
| --- | --- |
| `--examples` / `--no-examples` | Установить примеры страниц с компонентами, маршруты и тесты |
| `--redis` / `--no-redis` | Настроить Redis |
| `--redis-usage=cache,queue,sessions` | Какие возможности Redis включить; подразумевает `--redis` |
| `--font-subsets=latin,cyrillic` | Наборы символов шрифта Inter |
| `--octane` / `--no-octane` | Настроить Laravel Octane с RoadRunner |
| `--broadcasting` / `--no-broadcasting` | Настроить Broadcasting с Laravel Reverb |
| `--migrate` / `--no-migrate` | Выполнить миграции базы данных |
| `--force` | Перезаписать существующие примеры, настройки Redis, Octane и Broadcasting |

Без флагов установщик использует значения по умолчанию: без примеров, набор `latin` шрифта Inter, без Redis, без Octane, без Broadcasting, миграции включены. Если Redis, Octane или Broadcasting включён в DDEV, после установки выполните `ddev restart`, чтобы запустить сервис Redis, демоны Octane и Reverb и применить конфигурацию Nginx для Octane.

## Обратная связь

Вопросы, предложения и сообщения об ошибках оставляйте в [GitHub Issues](https://github.com/webtoucher/laravel-openvue-starter-kit/issues).

## Полезные команды

npm синхронизирует `App\Enums\Icon` с `@lucide/vue`. Если вы развёртываете PHP отдельно, включите в сборку сгенерированный файл `app/Enums/Icon.php`. Для ручной генерации выполните `ddev artisan icons:generate`.

```bash
ddev composer test          # Запустить тесты
ddev composer analyse       # Запустить PHPStan
ddev exec vendor/bin/pint   # Форматировать PHP-код
ddev npm run build          # Собрать фронтенд
ddev npm run typecheck      # Проверка типов TypeScript
ddev npm run lint           # ESLint
ddev vite restart           # Перезапустить Vite (или start, stop, status)
ddev octane restart         # Перезапустить Octane (или start, stop, status)
ddev reverb restart         # Перезапустить Reverb (или start, stop, status)
ddev logs -s web -f         # Следить за логами контейнера, включая Vite, Octane и Reverb
```
