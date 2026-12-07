# Pegasus project

Laravel 13 dashboard starter kit: nwidart modules, Spatie RBAC, Operator accounts, Inertia v3 + Svelte 5 (runes) + Tailwind 4, Wayfinder, Reverb, Horizon, Pest, Larastan level 7.

## Layout

- Backend: global code in `app/` (Services, Actions, Support, Http, Models); features in `modules/<Name>/` (`app/{Http,Services,Actions}`, `routes/web.php`, `views/` Svelte pages rendered as `<Name>::Page`).
- Frontend: Svelte code in `resources/frontend/` (`@/frontend/...`), CSS and images in `resources/assets/` (`@/assets/...`). Translations only in `lang/<locale>/messages.php` (`id`, `en`).

## Rules that always apply

- Controller → Service → Action: controllers stay HTTP-only, services hold use cases (DI, no queries), actions are the only code touching the database. Activate `module-development`.
- Grants go through `App\Services\RbacService`; the frontend checks permissions only with `useCan()`. Activate `rbac`.
- Every code change follows the `code-style` group skill for its language (`php-style`, `svelte-style`, `js-style`, `inertia-style`, `tailwind-style`); project skills win over the generic ones on paths and conventions.
- Dates from the backend are shown verbatim; all UI text goes through `t()`. Activate `data-conventions` and `i18n`.

## Skills

Skills live in `.agents/skills/<group>/<skill>/SKILL.md`. You MUST activate the relevant skill whenever you work in its domain — don't wait until you're stuck.

| Group | Skills | Origin |
|---|---|---|
| `code-style` | `php-style`, `svelte-style`, `js-style`, `inertia-style`, `tailwind-style` | project |
| `starter-kit` | `module-development`, `rbac`, `i18n`, `data-conventions`, `ui-components`, `release` | project |
| `frontend` | `inertia-svelte-development`, `wayfinder-development`, `tailwindcss-development`, `echo-development` | Boost, taken over |
| `general` | `laravel-best-practices`, `testing-best-practices`, `infer-conventions`, `boost-skills-sync`, `conventional-commits` | Boost, taken over (`boost-skills-sync`, `conventional-commits`: project) |
| `debugging` | `telescope-debugging` | Boost, taken over |
| `devops` | `deploying-to-cloud`, `configuring-horizon` | Boost, taken over |

- `boost.json` tracks no skills, so `boost:update` never rewrites `.agents/skills`. Pull upstream changes of the Boost-origin skills with the `boost-skills-sync` skill, never by re-enabling Boost skills.
- A new skill goes in the group it belongs to, in its own kebab-case folder (the folder name is the skill ID, unique across groups). Project skills share one shape: front matter with `name` (= folder) and a quoted `description` (`<what>. Use when … Triggers: …`), a short intro naming the neighbouring skills, `## <Topic> (PATENT RULE)` headings opened by the rule in bold, references to other skills by ID (`` the `rbac` skill ``), and a `## Verification` section.
- No other `.md` files directly in `.agents/skills/`: they would be read as skills.

## Checks

- PHP: `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse`, `php artisan test --compact` (includes `tests/Unit/Architecture`, which enforces the dependency naming and line-break rules).
- Frontend: `pnpm run types:check`, `pnpm run check`, `pnpm run build:ssr` (SSR is on: no browser APIs at init or in teardown).
