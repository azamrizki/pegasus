---
name: i18n
description: "Translations and locales in this project (id + en). Use when adding or changing any user-facing string, a lang/<locale>/messages.php key, a flash message, a validation attribute or message, an export header, pluralisation or a placeholder, or when touching locale switching (SetLocale, PreferenceService, /settings/preferences, app.supported_locales), the `translations` prop, useI18n() or /api/lang.json. Triggers: translate, t(), __(), lang, locale, Indonesian, English, i18n, plural."
---

# i18n

Two locales: `config('app.supported_locales')` = `['id', 'en']`, default and fallback `en` (`APP_LOCALE`,
`APP_FALLBACK_LOCALE`). Usage style of `useI18n()` in components is in the `inertia-style` skill.

## Single source

`lang/<locale>/messages.php` holds **every** UI string, for the frontend and the backend. The frontend ships no strings of its own.

- Both locales carry **exactly the same keys**. Add, rename or delete a key in `lang/en/messages.php` and `lang/id/messages.php`
  in the same change.
- One top-level section per feature, camelCase keys: `common`, `table`, `auth`, `errors`, `settings`, `dashboard`, `notifications`,
  `operator`, `role`, `permission`, `module`, `moduleGroup`, `fileManager`, `webConfig`, `logViewer`, `log`, `horizon`, ... A module's
  section is its name in camelCase (`file-manager` → `fileManager`). Inside it, the usual sub-sections are `title`, `fields`, `columns`,
  `filter`, `flash` (`created`, `updated`, `deleted`, ...), `confirm`, `errors`.
- Reuse `common.*` (`save`, `cancel`, `delete`, `name`, `status`, `created`, `active`, ...) and `table.*` instead of duplicating.
- Other files are Laravel's own and are used through `__()` only: `validation.php` (`:attribute` placeholders), `auth.php`,
  `passwords.php`, `pagination.php`, `actions.php`, `http-statuses.php`, plus `lang/en.json` / `lang/id.json` for framework strings.
  Keep their keys in parity too.

Check parity (prints nothing when the locales match):

```bash
php -r 'function f($a,$p=""){$o=[];foreach($a as $k=>$v){$o=array_merge($o,is_array($v)?f($v,"$p$k."):["$p$k"]);}return $o;}
foreach(glob("lang/en/*.php") as $e){$n=basename($e);$a=f(require $e);$b=f(require "lang/id/$n");
foreach(array_diff($a,$b) as $k)echo "only en: $n $k\n";foreach(array_diff($b,$a) as $k)echo "only id: $n $k\n";}'
```

## Placeholders and plurals

`messages.php` strings use **`{name}` placeholders** (vue-i18n syntax), not Laravel's `:name`.

```php
'confirm' => ['deleteTitle' => 'Delete role "{name}"?'],
'folders' => '{count} folder | {count} folders',
```

- Plural forms are separated by `' | '` (space, pipe, space). Two forms = `one | many`; three = `zero | one | many`.

**Frontend** — `const { t } = useI18n();` (`resources/frontend/composables/useI18n.ts`):

- `t('role.confirm.deleteTitle', { name: row.name })` replaces `{name}`; unknown placeholders stay as written.
- `t('fileManager.summary.folders', { count: 3 })` picks the plural form when `params.count` is a number, then replaces `{count}`.
- An unknown key returns the key itself. `DataTable` column `label`s and `useToast` texts are keys or `t()` results.

**Backend** — `__('messages.x')` returns the raw string: Laravel does **not** replace `{name}`. Replace it yourself:

```php
$message = __('messages.operator.flash.bulk');

return redirect()->route('operator.index')->with('success', strtr(is_string($message) ? $message : '', [
    '{applied}' => (string) $applied,
    '{total}' => (string) count($ids),
]));
```

- Plural on the backend: `trans_choice('messages.fileManager.flash.deleted', $count)` then `str_replace('{count}', ...)`
  (`FileManagerController::destroy()`). `trans_choice` follows Laravel's plural rules per locale (Indonesian always takes the first
  form), not the `zero | one | many` layout, so give backend-plural strings two forms.
- Controllers and FormRequests may call `__()`. Services inject `Illuminate\Contracts\Translation\Translator` and read
  `$this->translator` → `->get($key)` (returns `string|array`), with a private `translate()` helper that falls back to the key
  (`RoleService`, `TableExportService`).
- Flash messages, `AuthorizationException` / `ValidationException` messages, export headers (`TableExportService` translates the
  column keys) and the error page title (`messages.errors.<status>.title`) all come from `messages.php`.

## Validation

- Rule messages come from `lang/<locale>/validation.php` (Laravel `:attribute` syntax).
- Field names come from the FormRequest's `attributes()`, mapping each field to a `messages.<section>.fields.*` label
  (`SaveRoleRequest::attributes()`), so errors read in the active locale.

## How strings reach the page

- `HandleInertiaRequests::shareOnce()` sends `translations` = `LangCatalog::all()[$locale]` as an Inertia **once** prop keyed
  `translations.<locale>`: the client keeps it across visits and receives it again only after the locale changes. `locale` and
  `locales` are shared on every response.
- `App\Support\LangCatalog::all()` reads `messages` for every supported locale; outside the `local` environment it is cached under
  `lang:global` for an hour (`CACHE_TTL`). Nothing calls `LangCatalog::forget()`, so after deploying lang changes clear the cache
  (`php artisan cache:clear`, or `php artisan redis:flush`) or the old strings stay up to an hour.
- `GET /api/lang.json` (`api.lang`, public, exempt from `EnforceWebConfig`) returns all catalogs as JSON. The Svelte app itself reads
  the `translations` prop, not this endpoint.

## Locale resolution and switching

- `App\Http\Middleware\SetLocale` (web group, runs before `HandleInertiaRequests`): the operator's `locale` preference
  (`PreferenceService::get($operator, 'locale')`), else the session `locale`, else `config('app.locale')`; anything outside
  `app.supported_locales` falls back to the default.
- Switch: `PUT /settings/preferences` (route `settings.preferences`, `UpdatePreferencesRequest` validates `locale` with
  `Rule::in(app.supported_locales)`). `ProfileService::updatePreferences()` stores the preference and puts it in the session. The UI
  control is `resources/frontend/layouts/included/LocaleSwitcher.svelte` in the Topbar.
- The Web Config page can override the default locale at runtime (`SettingService::applyRuntime()`, see the `data-conventions` skill).

## Adding a locale

Add it to `app.supported_locales`, create `lang/<locale>/` with every file and key of `en`, and run the parity check (see Verification).

## Verification

- The parity check from "Single source" prints nothing.
- `php artisan test --compact --filter=Lang` passes (`composer test`, the whole suite, runs before a release only).
- New keys show translated in both locales (switch in the Topbar); a raw key on screen means a missing entry.
