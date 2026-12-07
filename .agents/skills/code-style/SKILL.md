---
name: code-style
description: The project's code style for every language in this repo. Use whenever you create, edit or review PHP, a Svelte component or page (resources/frontend, modules/*/views), a TypeScript/JS module, Inertia wiring (pages, layouts, shared props, forms, Wayfinder), or CSS/Tailwind under resources/assets.
---

# Code style

House rules of this Laravel 13 + Inertia v3 + Svelte 5 + Tailwind v4 kit. Formatters and linters decide
what they can (Pint, PHPStan, `vp fmt`, `vp lint`, svelte-check); these files cover the rest. Read the
file for the language you touch before you write code, and follow sibling files for anything not written
here.

| File | Covers | Read it when |
|---|---|---|
| [content/php.md](content/php.md) | constructor injection of contracts, property naming, line breaks after a dependency, imports and aliases, models, docblocks, Pest layout | you touch any `.php` file |
| [content/svelte.md](content/svelte.md) | Svelte 5 lock (runes only), reactivity, folder layout, naming, `<script>` sections, SSR-safe components | you touch a `.svelte` file |
| [content/js.md](content/js.md) | TS/JS modules (composables, stores, utils, types, `app.ts`), import ordering, `/** */` comments and sections, naming, formatting | you touch a `.ts`/`.js` file, or the `<script>` of a component |
| [content/inertia.md](content/inertia.md) | pages and module pages, layouts, shared props, forms, Wayfinder, `useI18n`/`useCan`/`useToast`/`useConfirm`/`useTable`, flash, dates, SSR | you add or change a page, a form, a request, or a controller's `render()` call |
| [content/tailwind.md](content/tailwind.md) | where CSS lives, nested semantic classes with `@apply`, Tailwind v4 scale and tokens, variants, `backdrop-filter` | you touch a `.css` file or a `class` attribute |

## Precedence

- This skill wins over the generic Boost skills (`inertia-svelte-development`, `wayfinder-development`,
  `tailwindcss-development`, `laravel-best-practices`) on project paths and conventions. Where they say
  `resources/js/Pages`, `@/actions` or `@/routes`, this project uses `resources/frontend/pages`,
  `modules/<Module>/views`, `@/frontend/actions/...` and `@/frontend/routes/...` (see
  [content/inertia.md](content/inertia.md)).
- The `ui-components` skill wins for files under `resources/frontend/components/ui/` and
  `resources/assets/css/components/ui/` (shadcn port: verbatim class strings, brackets allowed).
- Module structure, RBAC, i18n catalogs, data conventions and releases have their own skills
  (`module-development`, `rbac`, `i18n`, `data-conventions`, `release`); this skill only covers how the
  code is written.

## Verification

Run from the project root; every command must finish with zero errors and zero warnings.

```sh
# PHP
vendor/bin/pint --dirty           # format the files you changed
composer test                     # pint --test, phpstan (level 7), pest
composer ci:check                 # npm run check + npm run types:check + composer test
php artisan test --compact --filter=<Name>   # while iterating on one test file

# Svelte / TypeScript / CSS
npm run types:check               # svelte-check over resources/frontend and modules/*/views
npm run check                     # vp check: lint (type-aware) + format check of TS, JS, CSS
npm run check:fix                 # the same, fixing what it can
npm run build                     # production build
npm run build:ssr                 # client + SSR bundle, after any change to code that runs during render
```

`vp fmt` does not format `.svelte` or `.md` files: format those by hand (see
[content/js.md](content/js.md#formatting)).
