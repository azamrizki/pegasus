---
name: data-conventions
description: "Cross-cutting data rules of this project. Use when adding a model, a migration or a datetime column, showing a date, auditing a change (LogsActivity, ActivityLogService, operator_logs), caching a query (getCache, firstCache, FlushesQueryCache), sending a notification or a toast (NotificationService, Reverb, bell, useToast, flash), reading or writing runtime settings (SettingService, Web Config, EnforceWebConfig, web-config:reset), storing files (bucket disk), or working with queues, Horizon or Reverb. Triggers: date, datetime, timestamp, audit, log, cache, notify, notification, toast, setting, maintenance, whitelist, S3, upload, queue, job, broadcast."
---

# Data conventions

Model style (attributes, `@property` block, `casts()`) is in the `php-style` skill; which layer may touch
the database is in the `module-development` skill. Models live in `app/Models`.

## Dates (PATENT RULE)

**The backend formats, the frontend shows verbatim.**

- Every model `use`s `App\Traits\SerializesDates`, which serializes dates as `Y-m-d H:i:s` (no ISO-8601, no timezone).
- Every datetime column is `datetime`-cast so it goes through the trait. `created_at`, `updated_at`, `deleted_at` are cast by
  Eloquent; custom ones need an entry in `casts()` (`Operator`: `last_login`, `last_seen`, `totp_confirmed_at`;
  `NotificationRead`: `read_at`).
- `AppServiceProvider` sets `Date::use(CarbonImmutable::class)`: `now()` and casts give `CarbonImmutable`; type `@property` dates as
  `CarbonImmutable|null`.
- A hand-built row (a service shaping table rows) takes the serialized string from `$model->attributesToArray()`, not
  `$model->created_at` (`RoleService::tableRow()`). Exports pass the Carbon value; `TableExportService::value()` formats it the same way.
- The frontend renders the string **as is**, `—` when null. Never `new Date(...)`, `toLocaleString()` or reformatting for a table
  column or detail view. `DataTable` already shows raw values. Relative widgets ("5m ago") are a separate presentation.

## Audit log

- Models that `use App\Traits\LogsActivity` (`Operator`, `Module`, `ModuleGroup`, `Setting`) write a row on `created`, `updated`
  (changed attributes only, before/after), `deleted` / `force_deleted` and `restored`. Hidden attributes and the names in a
  `protected array $logExcept` property are left out. Wrap bookkeeping writes already covered by another event in
  `$model->withoutActivityLog(fn () => ...)`.
- Everything else is logged by the **service** through `App\Services\ActivityLogService::log(string $event, ?Model $subject = null,
  ?array $before = null, ?array $after = null, array $context = [], ?int $operatorId = null)`: relation syncs and Spatie models
  (`RoleService` logs `created`/`updated`/`deleted` with snapshots), `exported` (written by `TableExportService`), `reordered`,
  `retried`, `login`, `logout`, `login_failed` (`loginFailed()`). Use a past-tense snake_case event name.
- Rows go to `operator_logs` (`App\Models\OperatorLog`) with operator, IP, user agent, subject, before, after, context. A write with no
  signed-in operator (seeders, workers, tinker) is skipped unless `$operatorId` is passed; a failing write is logged, never thrown.
- Browse at `/log-operator` (Log module, `log-operator.read`); application log files at `/log-viewer`.

## Query cache

Opt-in builder macros registered on both builders (`App\Support\QueryCache\QueryCacheMixin`), used **inside actions**:

```php
return Module::query()->where('active', true)->getCache(300);   // ->firstCache($ttl) for one row
```

Modifiers: `cacheFor($ttl)`, `cacheForever()`, `cacheKey($key)`, `cacheTags($tags)`, `cachePrefix($prefix)`, `cacheStore($store)`,
`doNotCache()`. Config `config/query-cache.php` (`QUERY_CACHE_ENABLED`, `QUERY_CACHE_TTL` default 60 s, prefix `qc:`, tags need Redis);
reads inside a transaction skip the cache. Add the `App\Support\QueryCache\FlushesQueryCache` trait to an app-owned model whose
cached reads must drop on write; never on a model of an external/read-only connection (rely on the TTL). No code uses the macros yet.

Service-level caches use an injected `CacheRepository` with a `CACHE_KEY` constant and a `forget()` the writer calls:
`MenuService` (`modules:global`, dropped by `Module`/`ModuleGroup` model events), `SettingService` (`web-config`),
`LangCatalog` (`lang:global`). Spatie's permission cache is flushed through `RbacService::forgetCache()` (see `rbac`).

## Notifications vs toasts

- **Toast** = the immediate outcome of what the operator just did; it vanishes. Backend: `redirect()->...->with('success', __('messages...'))`
  (`success`, `error`, `warning`, `info` are shared as `flash` and shown by `AppLayout`). Frontend: `useToast()` (`toast.success(...)`).
- **Notification** = a durable message with per-operator read state, shown in the Topbar bell and audited on `/notification`.
  Emit it from a service (or job, command, listener) through the injected `App\Services\NotificationService`:

```php
$this->notificationService
    ->info(__('messages.brand.notify.imported'))
    ->description($summary)
    ->link('/brand')
    ->toAll();
```

  `info($title)`, `alert($title)` or `make($type, $title)` start an `App\Services\Notification\NotificationBuilder`; chain
  `description()`, `icon('tabler:...')`, `link()`, `data([...])`, `from($operator)`, `silent()` (no broadcast); nothing is written until a
  terminal: `toAll()` (one global row), `to($operator|$id|iterable)` (one row per recipient), `toRole('superadmin')`. `send(array)` skips
  the builder.
- Each row is pushed by `App\Events\NotificationCreated` (`ShouldBroadcastNow`, event `.notification.created`) on the private channel
  `notifications` or `notifications.operator.{id}` (`routes/channels.php`). A failed broadcast is logged, never fails the use case. The
  client subscribes lazily through `resources/frontend/utils/echo.ts`; the bell reads `/api/notifications*`.

## Runtime settings (Web Config)

- `App\Services\SettingService` owns the `settings` table (one key per row, `App\Models\Setting`, audited): `maintenance`,
  `maintenance_whitelist`, `access_whitelist`, `access_blacklist` (IPs or CIDR), `locale`, `timezone` — `SettingService::DEFAULTS` is
  the allow-list. `all()` / `get($key)` read a forever cache (`web-config`); `set(array)` writes and drops it. Never read the table directly.
- `applyRuntime()` (called in `AppServiceProvider::boot()`) lays the stored locale/timezone over `config/app.php`.
- The global `EnforceWebConfig` web middleware: blacklisted IP → 403; IP outside a non-empty access whitelist → 403; maintenance → 503
  unless the IP is on the maintenance whitelist, the operator can `web-config.update`, or the route is `auth.*`. `/api/lang.json` is exempt.
- Edited at `/web-config` (`web-config.read` / `web-config.update`, partial updates). Lockout recovery:
  `php artisan web-config:reset` (maintenance off, access lists cleared).

## Files

The FileManager module works on the S3-compatible `bucket` disk (`config/filesystems.php`, `BUCKET_*` env vars;
`Modules\FileManager\Support\FileManagerDisk::NAME`). Actions take it as `#[Storage('bucket')] FilesystemAdapter $filesystemAdapter`.
With `BUCKET_*` empty the module answers 500.

## Queues, Horizon, Reverb

- `.env.example`: Redis for cache and queue (`QUEUE_CONNECTION=redis`), `SESSION_DRIVER=database`, `BROADCAST_CONNECTION=reverb`.
  Tests run on in-memory SQLite with Telescope off (`phpunit.xml`).
- `composer dev` runs `php artisan dev`: server, Horizon, Reverb, Pail and Vite (`php artisan dev:list`).
- Queue workers are Horizon (`/horizon`, gate `viewHorizon` = `horizon.read`; in-app GUI `/monitor/horizon`). Jobs that need the actor
  must carry the operator id, because the audit log and `NotificationService::make()` read the signed-in operator.
- Telescope at `/telescope` (superadmin), pruned daily after 48 h (`routes/console.php`).

## Verification

```sh
php artisan test --compact --filter=<Class>Test   # dates as Y-m-d H:i:s, the audit row, the notification, the cache flush
composer test                                     # before a release only: pint, phpstan, the whole suite
pnpm run types:check                               # pages show backend dates verbatim
```
