---
name: module-development
description: "How to build a feature module end to end in this project (nwidart modules under modules/<Name>). Use when creating a module, adding a CRUD page, a controller, service, action, FormRequest, route file, DataTable endpoint, export, menu entry or module permission, or when deciding which layer (Controller, Service, Action) a piece of code belongs in. Triggers: module:make, new module, new page, CRUD, table, export, ModuleSeeder, slug, Service, Action."
---

# Module development

Covers the structure and flow of a feature. Style (DI, naming, line breaks, docblocks, Svelte, CSS) is the
`code-style` group (`php-style`, `svelte-style`, ...); grants and permission checks are the `rbac` skill;
strings are the `i18n` skill; dates, audit log, notifications and settings are the `data-conventions` skill.
A complete worked module is in [example.md](example.md).

## Layers (PATENT RULE)

**Every request flows Controller → Service → Action.** Nothing skips a layer, nothing flows back up.

| Layer | Class | Does | Never |
|---|---|---|---|
| Controller | `class XController extends App\Http\Controllers\Controller` | HTTP only: take a FormRequest (validation), the route model and `#[CurrentUser] Operator $actor`, call **one** service method, return `render()` / `response()->json()` / `redirect()->with('success', ...)` / a download | query, authorize beyond the route `can:`, open transactions, log |
| Service | `final readonly class XService` | use cases: RBAC containment through `RbacService` (`ensure*` throws `AuthorizationException`), `ConnectionInterface->transaction()`, `ActivityLogService->log()`, `NotificationService`, cache forgetting, shaping rows and props | write a query or touch `Model::query()`, `DB`, `Storage` (reads included) |
| Action | `final class Verb[Noun]` with one public `handle()` | the **only** code touching Eloquent, the query builder, the DB connection, a filesystem disk or Redis — reads as well as writes | call another action or any service |

- Global services live in `app/Services`, their actions in `app/Actions/<Area>/` (`Rbac`, `Menu`, `Setting`, ...).
  Module code lives in `modules/<Name>/app/Services` and `modules/<Name>/app/Actions` (namespace
  `Modules\<Name>\Services`, `Modules\<Name>\Actions`; the `app/` folder is not in the namespace).
- A service may call its own actions, global actions (`RoleService` uses `App\Actions\Rbac\RolePermissionNames`)
  and global services. A module calls **another module only through that module's service**, never its actions.
- An action may inject what it needs to reach storage (`ConnectionInterface`, `#[Storage('bucket')] FilesystemAdapter`,
  `PermissionRegistrar`), nothing else.
- Every instance comes through the constructor (DI). `static` is only for pure helpers in `app/Support` that touch no
  database (`TableSort`, `Version`, `Changelog`, `CsvExport`). `RbacService` and `DisplayTimezoneService` are the non-readonly
  services: they memoize (grant scopes, the display timezone) and are bound `scoped` in `AppServiceProvider`.
- Models stay lean: casts, relations, `#[Scope]`s, traits. No use-case logic. All models live in `app/Models`,
  migrations in `database/migrations`, factories in `database/factories` (modules have none of their own).
- FormRequests validate and expose typed getters (`filters()`, `perPage()`, `exportFormat()`, `roleData()`);
  `authorize()` returns `true` because the route's `can:` middleware already gated the request.

## Scaffold

```bash
php artisan module:make Brand --dry-run   # list the files it would write
php artisan module:make Brand        # PascalCase; no --inertia: the default stubs already give an Inertia controller and a Svelte page
composer dump-autoload               # the module composer.json is merged by composer-merge-plugin
php artisan module:make-service BrandService Brand
php artisan module:make-action CreateBrand Brand
php artisan module:make-request SaveBrandRequest Brand
```

Stubs come from `stubs/nwidart-stubs` (configured in `config/modules.php`). `module:make` writes `module.json`,
`composer.json`, `app/Providers/<Name>ServiceProvider.php` (extends `App\Providers\BaseModuleServiceProvider`, which loads
`routes/web.php` in the `web` group — no RouteServiceProvider or EventServiceProvider), `app/Http/Controllers/<Name>Controller.php`,
`routes/web.php`, `views/Index.svelte` and empty `app/Actions`, `app/Services`, `app/Http/Requests` folders, and enables the
module in `modules_statuses.json`. After scaffolding:

- Set `$moduleAlias` to the **kebab-case slug**: the stub writes the lowercased name (`filemanager`), which is wrong for
  multi-word modules (`file-manager`).
- Replace the stub page's literal `<PageTitle title="Brand" />` with `<PageTitle title={t('brand.title')} />` like every
  real page, and its `EmptyState` placeholder with the real UI.
- Never hand-create a module directory.

### `make:crud` (a whole CRUD module)

```bash
php artisan make:crud Brand --fields="name:string:unique,code:string:nullable,price:decimal,active:boolean" --soft-deletes --dry-run
php artisan make:crud ProductCategory                      # default fields: name:string:unique,active:boolean
```

- Name PascalCase singular; slug `product-category` (alias, URL, route names, permissions), table `product_categories`,
  lang section `productCategory`. Options: `--soft-deletes` (archive/restore, `{id}` routes), `--group=home` (a
  `ModuleSeeder` group), `--icon=tabler:box`, `--dry-run` (lists what it would write and edit), `--force` (else it refuses
  an existing module, model or migration).
- Fields `name:type[:nullable][:unique]`, snake_case; types `string`/`email` (searchable table column), `text` (form and
  export only), `integer`, `decimal` (15,2), `boolean` (switch, status badge, table filter; `active` defaults to true and
  shows active/inactive), `date`, `datetime` (the service shows it in the display timezone and stores it in `app.timezone`).
- Runs `module:make`, then writes from `stubs/crud/*.stub` (`App\Support\Crud\CrudStub`, per-field mapping in `CrudField`):
  model, migration, factory, routes, controller, service, actions (`TableQuery`, `Paginate`, `Create`, `Update`, `Delete`,
  plus `Find`/`Restore`), `XTableRequest`, `SaveXRequest`, `Index`/`Create`/`Edit` pages + `partials/XForm.svelte`, module
  CSS, `tests/Feature/Modules/<Name>/<Name>ControllerTest.php`; adds the lang sections (en + id), the `ModuleSeeder` entry,
  the `$fallbackSlugs` slug and the `app.css` import (skipped when present), and runs `composer dump-autoload`.
- Every generated module has record history: the provider's `$history = ['<slug>' => Model::class]` registers it
  (`BaseModuleServiceProvider` adds it to `config('history.subjects')`, reading needs `<slug>.read`), the Index row menu
  opens `HistorySheet`, the Edit page shows `HistoryTabs` (Details | History) through the form's `historyId` prop, and the
  field labels live in `views/partials/history.ts`. A searchable field also adds the command palette provider
  (`$commandSearch`).
- Restore from the history: a subject whose registry entry names a `restorer` (`$history = ['<slug>' => ['model' =>
  X::class, 'restorer' => XHistoryRestorer::class]]`, or `'restorer'` in `config/history.php`) lets operators holding
  `<slug>.update` put fields of an `updated` entry back (`POST /log-history/{slug}/{id}/restore`, body `{entry,
  fields}`; the timeline shows a restore button per entry and per field). The restorer implements
  `App\Contracts\HistoryRestorer` (`fields()`, `current()`, `restore()`) in `modules/<Name>/app/Services`: it
  validates with the FormRequest's rules (a `public static` rules method shared with `rules()`, e.g.
  `SaveXRequest::fieldRules($ignore)`) and saves through the module's own service, so containment, protected records
  and the audit row stay those of the Edit form; the audit row gets `restored_from` in its context
  (`ActivityLogContext`). `make:crud` writes `XHistoryRestorer` (all fields), `FindLiveX` and the service's
  `liveValues()` / `restoreValues()`; the Index page reloads its table and the Edit form reloads its props and resets
  (`onrestored`). Without a restorer the history is read-only.
- Then: `php artisan migrate`, both seeders, `php artisan wayfinder:generate --with-form --path=resources/frontend/wayfinder`
  (with cached routes, prefix `APP_ROUTES_CACHE=<missing file>`), the module's tests; refine the strings (the Indonesian
  labels fall back to English) and the pages from there.

## Slug (PATENT RULE)

**One flat kebab-case slug, spelled identically in four places:** the menu `alias`, the URL prefix, the route-name prefix and
the permission names (`<slug>.read|create|update|delete`).

- Sub-features join with a hyphen, never a dot or a nested path: `module-group`, `log-viewer`, `log-operator`.
- The dot is reserved for the action. One prefix per module, so `/module` and `/module-group` never overlap.
- Legacy exception, leave as is: Role and Permission use plural URLs `/roles`, `/permissions` with singular alias, route names and
  permissions (`role.index`, `role.read`). Vendor-collision exception: the Horizon GUI lives at `/monitor/horizon`, route names
  `monitor.horizon.*`, permission slug `horizon` (Laravel Horizon owns `/horizon` and `horizon.*`).
- Never rename a slug that is live: route files spell `can:<slug>.<action>` out, so a rename leaves routes gated by a permission
  nobody holds (see the `rbac` skill). If the owner asks for one, it touches the route file, `$moduleAlias`, redirects, views,
  `ModuleSeeder`, `RolePermissionSeeder::$fallbackSlugs`, and the stored rows (`modules`, `permissions.name` updated in place —
  deleting and recreating a permission drops every role grant).

## Routes

`modules/<Name>/routes/web.php`, one group per slug, every route gated:

```php
Route::name('brand.')
    ->prefix('brand')
    ->controller(BrandController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:brand.read');
        ...
    });
```

Standard CRUD endpoints (Operator, Module, ModuleGroup follow it in full):

| Method | Path | Name | Gate | Returns |
|---|---|---|---|---|
| GET | `/{slug}` | index | `{slug}.read` | Inertia page, rows fetched by the table |
| GET | `/{slug}/table` | table | `{slug}.read` | JSON `{ success: true, data: <LengthAwarePaginator>, summary: { unfiltered, totals } }` |
| GET | `/{slug}/export` | export | `{slug}.read` | CSV/XLSX download (`?format=csv\|xlsx`) |
| GET | `/{slug}/create` | create | `{slug}.create` | Inertia form |
| POST | `/{slug}` | store | `{slug}.create` | redirect to index with flash |
| GET | `/{slug}/{model}/edit` | edit | `{slug}.update` | Inertia form |
| PUT | `/{slug}/{model}` | update | `{slug}.update` | redirect with flash |
| DELETE | `/{slug}/{id}` | destroy | `{slug}.delete` | redirect with flash |
| PATCH | `/{slug}/{id}/restore` | restore | `{slug}.delete` | redirect with flash (soft-deleting models only) |

- Bind the model (`{role}`) for live rows. Use `{id}` + `->whereNumber('id')` when the route must reach soft-deleted rows
  (Operator `destroy`/`restore`, all Module/ModuleGroup row routes): binding would 404 on them.
- Variations on file: `operator` adds `PATCH /operator/bulk` (`operator.update`); `module` adds `GET /module/sort` (`module.read`)
  and `PATCH /module/reorder` (`module.update`); `roles`/`permissions` have no `restore`; `log-operator` is `index`/`table`/`export`;
  `log-viewer` is `index`/`content`; `notification` adds `stats` and `show`, and its bell API lives at `/api/notifications*`
  (`api.notifications.*`); `file-manager` has `index`, `list`, `download`, `store`, `folder`, `rename`, `destroy`; `web-config` is
  `index` + `update`.
- Wayfinder generates `@/frontend/wayfinder/actions/Modules/<Name>/Http/Controllers/<Name>Controller` from these routes (Vite plugin);
  use it in pages, never hard-coded URLs.

## Table and export

- `XTableRequest` validates `search`, filters, `sortColumn`, `sortDir`, `page`, `perPage` (default `PER_PAGE = 25`, max 500)
  and `format`; copy `modules/Role/app/Http/Requests/RoleTableRequest.php`.
- One action builds the query (`XTableQuery::handle(array $filters): Builder`, every filter key optional and skipped when missing), sorting through
  `App\Support\TableSort::apply($query, $filters, self::SORTABLE, '<default column>')` — a whitelist, never `orderBy($input)`.
  Another action paginates it (`PaginateX`). Table and export share the query action.
- The service adds `tableSummary(array $filters): array` through `App\Services\TableSummaryService::summary(fn (array $filters): Builder => <XTableQuery>, $filters, $sums)`:
  `unfiltered` = row count without search/filters, archive switch kept (null when none is active); `totals` = SUM of the whitelisted
  `$sums` columns over the filtered rows (`{}` when none).
- The controller wraps both: `response()->json(['success' => true, 'data' => $rows, 'summary' => $summary])`. The page consumes it with
  `useTable()` + `<DataTable>` (`resources/frontend/composables/useTable.svelte.ts`, docblock example in
  `resources/frontend/components/table/DataTable.svelte`).
- Export through `App\Services\TableExportService::download(self::SLUG, $query, $columns, $format)`: columns are
  `'messages.<key>' => fn (Model $row) => value`, the same translation keys and display text as the table columns, never `toArray()`.
  It streams in chunks, names the file `<slug>-<Ymd-His>.<ext>`, answers 422 to an unknown format and writes the `exported`
  audit row.

## Menu and permissions

1. Add the entry to the `$modules` list in `database/seeders/ModuleSeeder.php`:
   `['alias' => 'brand', 'label' => 'Brands', 'icon' => 'tabler:tag', 'url' => '/brand', 'route_name' => 'brand.index', 'permission' => ['brand.read'], 'group' => 'home', 'order' => 5]`
   (`group` = ModuleGroup alias for a top-level item, `parent` = Module alias for a nested one).
2. Nothing else for permissions: `RolePermissionSeeder` derives `brand` from `['brand.read']`, creates
   `brand.read/create/update/delete`, gives superadmin everything and `operator` the `.read` ones. A slug without a menu entry
   goes in `RolePermissionSeeder::$extraSlugs`; add new slugs to `$fallbackSlugs` too.
3. Apply: `php artisan db:seed --class=ModuleSeeder` then `php artisan db:seed --class=RolePermissionSeeder` (idempotent). The
   sidebar cache (`modules:global`) is dropped by the model events registered in `AppServiceProvider::configureMenuCache()`.

## Frontend

- Pages: `modules/<Name>/views/<Page>.svelte`, rendered as `$this->render('<Name>::<Page>', $props, $title)`. Shared form parts go
  in `views/partials/` and are imported relatively. `render()` adds the `pageHeader` prop from the menu row of `$moduleAlias`
  (`$title` null = module label, string = `Label > Title`, array = replaces the header).
- Pages use `AppLayout` (module script), `PageTitle`, `useI18n`, `useCan`, `useConfirm`, `useTable`; create/edit pages use a
  `useForm(XController.store(), {...})` store rendered with `AppForm` and the form kit's elements (the `forms` skill) inside the
  shared `crud-*` classes of `resources/assets/css/layouts/crud.css`.
- **Elements only:** every input of a module view is a form kit element (`TextElement`, `SelectElement`, `DateRangeElement`,
  ...) in an `AppForm` or a `FieldScope`, and every form or dialog button a `ButtonElement` (AppForm `actions`, a
  `FormActions` footer). No raw `<input>` / `<select>` / `<textarea>` and no import from `components/form/controls`
  (`tests/Unit/Architecture/FrontendElementsTest.php`). Toolbar, bulk and menu buttons of a DataTable stay `Button` /
  `DropdownMenuItem` from `components/ui`.
- **Index filters:** declare the filter keys and their chip labels in `useTable({ filters: { active: '' }, filterLabels: { ... } })`
  and put plain elements named after those keys in DataTable's `filters` snippet; the table wraps them in a FieldScope over
  the draft `table.filters` (applied with the panel's Apply button, Enter or `mod+enter`). Search, rows per page (the ⚙
  menu), the archive toggle and Share are built in. Other snippets: `toolbar` (Add button), `bulk({ keys, clear })`
  (rows are selectable by default, so Copy selected works everywhere; `selectable={false}` turns it off),
  `menu({ row })` (row ⋯ menu) or `actions({ row })` (inline buttons), `card`, `empty`. Real pages:
  `modules/Operator/views/Index.svelte`, `modules/Log/views/Operator.svelte`. The address bar follows the view (search,
  sort, page, filters, archive) so it can be shared; give a second table on the same page `useTable({ syncUrl: false })`.
- **Phone cards:** below 768px rows show as cards (title = first column, the rest one per row with a line between).
  Give the status column `card: 'head'` (badge next to the title); `hideOnMobile` drops a column from the cards. Users can switch phones to the desktop table (⋯ menu) and back (⚙ menu).
- A list outside DataTable selects rows with `DataTableCheckbox` (`@/frontend/components/table`; the file manager).
- The state or kind of a record (status columns, a setting's state, event names) is a `StatusBadge`
  (`@/frontend/components/page`: `status="active|inactive|blocked|archived"` brings tone and label, else `tone` =
  success / warning / destructive / info / accent / neutral + `label`), never a plain `Badge` with module colours.
- A field description stays one line; a longer one is cut and opens whole in a tooltip (FieldHint, automatic).
- Empty panels and lists use `EmptyState` (`@/frontend/components/page`: `icon`, `title`, `description`,
  `actions` snippet); summary cards above a table `StatGrid` + `StatCard` (same barrel); charts the wrappers of
  `@/frontend/components/chart` (`AreaChart`, `BarChart`, `LineChart`, `PieChart`, `RadarChart`, `RadialChart`,
  `ChartRangeSelect`), not the primitives of `components/core/chart` / `components/ui/chart` they wrap (those stay for the
  wrappers and the ported shadcn examples). Live examples: `/showcase/blocks` (`modules/Showcase/views/blocks/`).
- Sensitive actions (delete, bulk changes) carry the `pin.confirm` route middleware next to `can:`, and the page asks with
  `confirm({ ..., pin: true })`: the dialog checks the PIN of an operator who set one before the request goes out (see the
  `rbac` skill, "PIN confirmation").
- Module CSS: `resources/assets/css/modules/<slug>.css`, every rule nested under one `.<slug>-page` class, imported in
  `resources/assets/css/app.css` with the other modules.
- Strings: a `<camelCaseName>` section in `lang/{en,id}/messages.php` (see the `i18n` skill).

## Tests

One Pest file per class under test, at the class path: `tests/Feature/Modules/<Name>/<Name>ControllerTest.php`, `describe()` per
controller action. Build actors with `Operator::factory()->withPermissions(['brand.read'])->create()`; seed `ModuleSeeder` when the
page header matters. Cover per action: renders/redirects, `assertForbidden()` without the permission, guest redirect to
`auth.login`, validation, RBAC containment, the audit row. See `tests/Feature/Modules/Role/RoleControllerTest.php`.

## Verification

- [ ] `module:make`, `composer dump-autoload`, `$moduleAlias` = slug
- [ ] routes gated with `can:<slug>.<action>`, slug identical in alias/URL/route names/permissions
- [ ] controller → one service call; service → actions; actions alone touch storage
- [ ] FormRequests with typed getters; RBAC option lists validated with `Rule::in()` (see the `rbac` skill)
- [ ] `ModuleSeeder` entry, seeders run; strings in both `lang/en` and `lang/id`
- [ ] views use form kit elements only (`php artisan test --compact --filter=FrontendElements`)
- [ ] module CSS imported in `app.css`; tests at the class path
- [ ] `php artisan test --compact --filter=<Name>` for the module's tests, `pnpm run check`, `pnpm run types:check` (`composer test`
      runs before a release only)
