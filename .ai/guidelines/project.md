# Pegasus project

Laravel 13 dashboard starter kit: nwidart modules, Spatie RBAC, Operator accounts, Inertia v3 + Svelte 5 (runes) + Tailwind 4, Wayfinder, Reverb, Horizon, Pest, Larastan level 7.

## Layout

- Backend: global code in `app/` (Services, Actions, Support, Http, Models); features in `modules/<Name>/` (`app/{Http,Services,Actions}`, `routes/web.php`, `views/` Svelte pages rendered as `<Name>::Page`).
- Frontend: Svelte code in `resources/frontend/` (`@/frontend/...`), CSS and images in `resources/assets/` (`@/assets/...`). Translations only in `lang/<locale>/messages.php` (`id`, `en`).
- Components: `components/ui` (shadcn port), `components/form` (form kit: AppForm, FieldScope, elements; its input primitives in `form/controls` are internal), `components/table` (DataTable), `components/chart`, `components/page` (PageTitle, EmptyState, StatCard, StatGrid), `components/core` (internals). Layouts: `AppLayout` (signed-in, chrome in `layouts/parts`) and `AuthLayout` (guest screens); their look comes from `config/ui.php`.
- Live reference of the frontend library: the Showcase module (`/showcase`, permission `showcase.read`; examples under `modules/Showcase/views/{examples,ui,blocks}`).

## Rules that always apply

- Controller → Service → Action: controllers stay HTTP-only, services hold use cases (DI, no queries), actions are the only code touching the database. Activate `module-development`.
- Grants go through `App\Services\RbacService`; the frontend checks permissions only with `useCan()`. Activate `rbac`.
- Every code change follows the `code-style` group skill for its language (`php-style`, `svelte-style`, `js-style`, `inertia-style`, `tailwind-style`); project skills win over the generic ones on paths and conventions.
- Dates from the backend are shown verbatim; all UI text goes through `t()`. Activate `data-conventions` and `i18n`.
- Keyboard shortcuts are written once as `mod+<key>` and shown or matched only through `useShortcut()` / `<KbdShortcut>` (⌘ on macOS and iOS, Ctrl elsewhere); never hard-code `Ctrl`, `⌘` or `ctrlKey || metaKey`. Activate `ui-components`.
- Every input in pages, layouts and modules is a form kit element (in `AppForm` or `FieldScope`) and every form button a `ButtonElement`; no raw `<input>` / `<select>` / `<textarea>` (`tests/Unit/Architecture/FrontendElementsTest.php`). Activate `forms`.

## Skills

Skills live in `.agents/skills/<group>/<skill>/SKILL.md`. You MUST activate the relevant skill whenever you work in its domain — don't wait until you're stuck.

| Group | Skills | Origin |
|---|---|---|
| `code-style` | `php-style`, `svelte-style`, `js-style`, `inertia-style`, `tailwind-style` | project |
| `starter-kit` | `module-development`, `forms`, `rbac`, `i18n`, `data-conventions`, `ui-components`, `release` | project |
| `frontend` | `inertia-svelte-development`, `wayfinder-development`, `tailwindcss-development`, `echo-development` | Boost, taken over |
| `general` | `laravel-best-practices`, `testing-best-practices`, `infer-conventions`, `boost-skills-sync`, `conventional-commits` | Boost, taken over (`boost-skills-sync`, `conventional-commits`: project) |
| `debugging` | `telescope-debugging` | Boost, taken over |
| `devops` | `deploying-to-cloud`, `configuring-horizon` | Boost, taken over |

- `boost.json` tracks no skills, so `boost:update` never rewrites `.agents/skills`. Pull upstream changes of the Boost-origin skills with the `boost-skills-sync` skill, never by re-enabling Boost skills.
- A new skill goes in the group it belongs to, in its own kebab-case folder (the folder name is the skill ID, unique across groups). Project skills share one shape: front matter with `name` (= folder) and a quoted `description` (`<what>. Use when … Triggers: …`), a short intro naming the neighbouring skills, `## <Topic> (PATENT RULE)` headings opened by the rule in bold, references to other skills by ID (`` the `rbac` skill ``), and a `## Verification` section.
- No other `.md` files directly in `.agents/skills/`: they would be read as skills.

## Checks (PATENT RULE)

**Per task, check only the scope of the change; the full suite runs before a release.** A full run takes long, so it is not repeated on every task.

- Per task, PHP: `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse <changed paths>`, `php artisan test --compact --filter=<Name>` for the tests of the changed classes (add `--filter=Architecture` when a Service, Action, Controller or Middleware changed: `tests/Unit/Architecture` enforces the dependency naming and line-break rules).
- Per task, frontend (only when it changed): `pnpm run types:check`, `pnpm run check`; `pnpm run build:ssr` when code that runs during render changed (SSR is on: no browser APIs at init or in teardown).
- Before a version release or a public release only: the full suite, `composer ci:check` (`composer test` + lint + types) and `pnpm run build:ssr` (the `release` skill).
