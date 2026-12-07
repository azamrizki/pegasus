# Pegasus project

Laravel 13 dashboard starter kit: nwidart modules, Spatie RBAC, Operator accounts, Inertia v3 + Svelte 5 (runes) + Tailwind 4, Wayfinder, Reverb, Horizon, Pest, Larastan level 7.

## Layout

- Backend: global code in `app/` (Services, Actions, Support, Http, Models); features in `modules/<Name>/` (`app/{Http,Services,Actions}`, `routes/web.php`, `views/` Svelte pages rendered as `<Name>::Page`).
- Frontend: Svelte code in `resources/frontend/` (`@/frontend/...`), CSS and images in `resources/assets/` (`@/assets/...`). Translations only in `lang/<locale>/messages.php` (`id`, `en`).

## Rules that always apply

- Controller → Service → Action: controllers stay HTTP-only, services hold use cases (DI, no queries), actions are the only code touching the database. Activate `module-development`.
- Grants go through `App\Services\RbacService`; the frontend checks permissions only with `useCan()`. Activate `rbac`.
- Follow the `code-style` skill for every PHP, Svelte, TypeScript, Inertia and CSS change; its project paths win over Boost skills that mention `resources/js/Pages` or `@/actions`.
- Dates from the backend are shown verbatim; all UI text goes through `t()`. Activate `data-conventions` and `i18n`.
- shadcn/ui port under `resources/frontend/components/ui`: activate `ui-components`.
- Versioning and changelog: activate `release`.

## Checks

- PHP: `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse`, `php artisan test --compact` (includes `tests/Unit/Architecture`, which enforces the dependency naming and line-break rules).
- Frontend: `npm run types:check`, `npm run check`, `npm run build:ssr` (SSR is on: no browser APIs at init or in teardown).
