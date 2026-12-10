# Project Instructions

## Documentation

- Documentation is maintained in two languages:
  - English: `README.md`
  - Russian: `README.ru.md`
- Whenever you change any documentation, update both language versions in the same change.
- Keep the language switcher at the top of every document in sync (`🇬🇧 English`, `🇷🇺 Русский`).

## Tooling

- Laravel Boost is available as a development dependency and exposes an MCP server via `ddev artisan boost:mcp`.
- The project uses OpenVue, not PrimeVue. OpenVue keeps the PrimeVue 4 API, but components are auto-imported through `@openvue/auto-import-resolver`, theme presets live in `resources/js/theme`, icons come from `@lucide/vue`, and Inertia-aware menu wrappers live in `resources/js/components/router-link-menus`.
- `resources/js/types/generated.d.ts` and `resources/js/utils/route.ts` are generated. Run `ddev artisan typescript:transform` after changing Data classes or route signatures instead of editing them by hand.

## Git

- Stage all changes with `git add`; do not commit unless explicitly asked.
