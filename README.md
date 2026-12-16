# Pegasus

An admin starter kit on **Laravel 13 + Inertia v3 + Svelte 5**: authentication with 2FA and PIN, role-based access
control, a Vueform-like form library, a data table, notifications over WebSockets, monitoring and a live Showcase of
every component. Modules are self-contained (`nwidart/laravel-modules`), so a new feature is a new module.

## Stack

| Layer | Tools |
| --- | --- |
| Backend | PHP 8.5, Laravel 13, nwidart modules, spatie/laravel-permission, Horizon, Reverb, Telescope |
| Frontend | Svelte 5 (runes), Inertia v3 with SSR, Tailwind CSS 4, Wayfinder (typed routes), a hand-written shadcn/ui port |
| Data | PostgreSQL, Redis (cache, queue, sessions), S3-compatible storage for files |
| Tooling | pnpm, Vite+ (`vp`: build, lint, format), svelte-check, Pest, Pint, Larastan, Laravel Boost |

## Features

- **Auth** (`modules/Auth`): sign-in, TOTP two-factor with recovery codes, a 6-digit PIN (second factor when TOTP is
  off, confirmation of sensitive actions, lock screen after idle time), an optional site passcode and optional self
  sign-up.
- **Access control**: operators (`modules/Operator`), roles (`modules/Role`), permissions (`modules/Permission`) and a
  database-driven sidebar menu (`modules/Module`, with drag-and-drop ordering).
- **Settings**: profile, password, PIN, two-factor, active sessions and preferences (theme, language).
- **Dashboard**, **Changelog** (from `CHANGELOG.md`), **operator log** and **log viewer** (`modules/Log`).
- **Notifications** (`modules/Notification`): send to operators or roles, live bell and drawer over Reverb.
- **Monitoring** (`modules/Monitoring`): Horizon jobs, queues, workload and metrics inside the app.
- **Web config** (`modules/WebConfig`): maintenance mode and IP allow / block lists.
- **File manager** (`modules/FileManager`): browse, upload, rename and delete on the `bucket` S3 disk.
- **Showcase** (`modules/Showcase`, `/showcase`): every form element, form layout, the data table, the ui components
  and blocks (charts, dashboard, auth layouts, sidebar), each rendered live next to its own source code.
- English and Indonesian translations (`lang/en`, `lang/id`).

## Requirements

- PHP 8.3+ (8.5 is what the project and CI run) with `pdo_pgsql` and `redis`
- Composer 2, Node.js 22+ and pnpm (`corepack enable pnpm`)
- PostgreSQL and Redis
- An S3-compatible bucket for uploads and the file manager (optional for a first run)

## Getting started

```bash
git clone https://github.com/azamrizki/pegasus.git
cd pegasus
scripts/setup
```

`scripts/setup` is interactive and safe to re-run: it checks the prerequisites, writes `.env` (app name, URL,
PostgreSQL), installs the Composer and pnpm dependencies, generates `APP_KEY` and the Reverb credentials, runs the
migrations with the seeders (roles, permissions, menu, default operators) and builds the assets.

The non-interactive alternative is `composer setup`, followed by `php artisan db:seed`.

Start everything for development:

```bash
composer run dev
```

This runs `php artisan dev`: the PHP server, Vite, Horizon (the queue), Reverb and a log tail (Pail) side by side.

The seeders create two accounts for local use: `superadmin` (all permissions) and `operator` (read-only), both with
the password `qwe123`. Change them, or create your own with `php artisan operator:create`, before anything leaves
your machine.

### HTTPS in development

When `ssl/<base-domain>/{privkey,fullchain}.pem` exists (or `VITE_SSL_DIR` points to a folder with them), the Vite dev
server serves over HTTPS. `scripts/copy-ssl /etc/letsencrypt/live/<domain>` copies a Let's Encrypt certificate there
with the right owner.

## Configuration

Besides the usual Laravel settings, `.env.example` is grouped by section. The project-specific parts:

| Setting | Where | What it does |
| --- | --- | --- |
| Sidebar look | `config/ui.php` `sidebar.variant` / `collapsible` / `side` | `sidebar`, `floating` or `inset`; `icon`, `offcanvas` or `none`; `left` or `right` |
| Auth screens | `config/ui.php` `auth.layout` / `image_side` | `showcase`, `image`, `split`, `card`, `muted` or `simple` |
| Self sign-up | `AUTH_REGISTRATION`, `AUTH_REGISTRATION_ROLE` | off by default; new operators get the given role (default `operator`) |
| Files | `BUCKET_*`, `UPLOAD_MAX_KB` | the `bucket` S3 disk; browsers upload straight to it, so the bucket needs CORS allowing `PUT` from `APP_URL` and exposing the `ETag` header |
| WebSockets | `REVERB_*`, `VITE_REVERB_*` | Reverb server and the browser connection; `scripts/reverb-id` generates the credentials |
| Query cache | `QUERY_CACHE_ENABLED`, `QUERY_CACHE_TTL` | caching of query results (`config/query-cache.php`, needs a taggable store) |
| Telescope | `TELESCOPE_ENABLED` | turns Telescope on or off |

## Project structure

```
app/                         shared backend: Services, Actions, Support, Http, Console commands
config/ui.php                sidebar and auth screen layout
modules/<Module>/            one feature each: app/ (controllers, services, actions, requests), routes/, views/ (Svelte pages)
resources/
├── assets/css/              Tailwind CSS: components/, layouts/, modules/ (one file per area)
└── frontend/
    ├── components/          Svelte components only, each folder with an index.ts barrel
    │   ├── form/            the form library: AppForm, FieldScope, elements, layouts, schema
    │   ├── table/           DataTable
    │   ├── chart/           AreaChart, BarChart, LineChart, PieChart, RadarChart, RadialChart
    │   ├── page/            PageTitle, EmptyState, StatCard, StatGrid
    │   ├── ui/              the shadcn/ui port (visual components)
    │   └── core/            internals (Portal, menu, chart engine)
    ├── lib/                 logic of the components, same paths (contexts, state, composables)
    ├── types/               app/ types and components/ types, mirroring the folders
    ├── composables/         app composables (useTable, useI18n, useCan, useConfirm, ...)
    ├── layouts/             AppLayout, AuthLayout and their parts
    ├── pages/               core pages (dashboard, settings, changelog, errors)
    └── wayfinder/           generated typed routes (git-ignored)
scripts/                     setup and server scripts
stubs/nwidart-stubs/         templates for php artisan module:make
```

## Building features

- **Backend:** Controller → Service → Action. Only Actions touch the database; everything is injected through the
  container (contracts, not facades, in services, actions and HTTP code).
- **Forms and inputs:** every input is a form library element (`TextElement`, `SelectElement`, `DateRangeElement`,
  `ButtonElement`, ...) inside `AppForm` (an Inertia `useForm()` store with Laravel Precognition) or `FieldScope`
  (filters, toolbars, settings). Raw `<input>` / `<select>` / `<textarea>` are not allowed in pages, layouts or modules.
- **Lists:** `useTable()` and `<DataTable>`, with filters written as elements in its `filters` snippet.
- **New module:** `php artisan module:make Brand`, then follow the `module-development` skill.
- Open `/showcase` for a working example of every component; the code shown there is the example file itself.

The detailed rules live in `.agents/skills/` (starter-kit, code-style, frontend, general, ...) and `AGENTS.md`.

## Quality checks

```bash
composer test          # Pint (check), Larastan, Pest
pnpm run check         # Vite+ lint and format check
pnpm run types:check   # svelte-check
pnpm run build:ssr     # client and SSR bundles
composer ci:check      # everything above, as run by GitHub Actions
```

Architecture tests in `tests/Unit/Architecture` guard the dependency style, the elements-only rule and the
`components/` folder layout.

## Deployment

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
pnpm install && pnpm run build:ssr
sudo scripts/supervisor-setup --ssr  # keeps php artisan inertia:start-ssr running
```

Server helpers in `scripts/`:

- `supervisor-setup`: Supervisor programs for Horizon, Reverb and the Inertia SSR server.
- `cronjob-setup`: the Laravel scheduler cron entry (Telescope and expired-upload pruning).
- `logrotate-setup`: rotation of the scheduler and PM2 logs.
- `nginx/reverb-location.conf`: serves Reverb on the app's own HTTPS domain.
- `ecosystem.config.cjs`: a PM2 process for the Vite dev server.

## Releases

Commits follow [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/). A release is:

```bash
php artisan version:bump        # next version from the commits, updates version.json and CHANGELOG.md, commits and tags
git push --follow-tags
```

`--dry-run` previews the version and the changelog section.

## AI coding agents

The project is set up for coding agents through Laravel Boost: `AGENTS.md` (generated from `.ai/guidelines` with
`php artisan boost:update --no-discover -n`) and the skills in `.agents/skills/`. Boost's own skills are maintained
in-repo; upstream changes come in through `.agents/skills/general/boost-skills-sync`.
