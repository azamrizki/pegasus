<laravel-boost-guidelines>
=== .ai/project rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `pnpm run build` or ask the user to run `pnpm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Pages live in `resources/frontend/pages` (app pages) and `modules/<Module>/views` (module pages, rendered as `Module::Page`). Use `Inertia::render()` or the base controller's `$this->render()` for server-side routing instead of Blade views. Never `resources/js/Pages` (see the `inertia-style` skill).
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-svelte-development` when working with Inertia Svelte client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. In this project the output lives in one git-ignored folder, `resources/frontend/wayfinder`: import controller actions from `@/frontend/wayfinder/actions/...` (e.g. `@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController`) and named routes from `@/frontend/wayfinder/routes/...`; shared types such as `RouteDefinition` come from `@/frontend/wayfinder/wayfinder`. Never `@/actions` or `@/routes`. Regenerate with `php artisan wayfinder:generate --path=resources/frontend/wayfinder --with-form` (the Vite plugin does it in dev).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-svelte/core rules ===

# Inertia + Svelte

- IMPORTANT: Activate `inertia-svelte-development` when working with Inertia Svelte client-side patterns.

</laravel-boost-guidelines>
