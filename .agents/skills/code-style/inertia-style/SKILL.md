---
name: inertia-style
description: "Inertia v3 wiring of this project. Use when you add or change a page or module page, a layout, shared props, a form or request, a controller's render() call, Wayfinder imports, flash messages, dates in props, the project composables (useI18n, useCan, useToast, useConfirm, useTable) or anything that runs during SSR. Triggers: Inertia, page, layout, props, form, useForm, router, Wayfinder, flash, SSR, render()."
---

# Inertia v3 wiring

How pages, layouts, props, forms and requests are wired in this project. Component style is in
the `svelte-style` skill, imports and sections in the `js-style` skill, CSS in the `tailwind-style` skill.

**Project paths.** Generic Laravel, Inertia and Wayfinder docs use `resources/js/Pages`, `@/actions` and
`@/routes`; this project uses:

| Generic docs say | This project |
|---|---|
| `resources/js/Pages/...` | `resources/frontend/pages/...` (app pages), `modules/<Module>/views/...` (module pages) |
| `@/actions/...` | `@/frontend/wayfinder/actions/...` |
| `@/routes/...` | `@/frontend/wayfinder/routes/...` |
| `@/wayfinder` | `@/frontend/wayfinder/wayfinder` |

## Pages

`resources/frontend/app.ts` resolves page names:

| Rendered as | File |
|---|---|
| `'Dashboard'`, `'settings/Profile'` | `resources/frontend/pages/Dashboard.svelte`, `resources/frontend/pages/settings/Profile.svelte` |
| `'Operator::Index'`, `'Module::group/Edit'` | `modules/Operator/views/Index.svelte`, `modules/Module/views/group/Edit.svelte` |

- A module's pages live in its own `views/`, never in `resources/frontend/pages`. Components and types used
  only by those pages go in `views/partials/` (`partials/OperatorFields.svelte`, `partials/types.ts`).
- Controllers of signed-in pages render through the base controller, which adds the `pageHeader` prop the
  Topbar shows (from the module's menu row, `$moduleAlias`):

```php
$formOptions = $this->operatorService
    ->formOptions($actor);

return $this->render('Operator::Create', $formOptions, __('messages.operator.addTitle'));
```

- Guest pages (the Auth module) call `Inertia::render('Auth::Login', ['canRegister' => ...])` directly: they have no
  persistent layout and no page header.
- A page without a menu row (Dashboard) names itself for the Topbar with
  `setLayoutProps({ title: t('common.dashboard') });` in `define initialization`.
- The browser tab title: `<PageTitle title={t('operator.title')} />` (`PageTitle` from `@/frontend/components/page`,
  it appends the app name).

## Layouts

Persistent layouts go in `<script module>` under `define layout`:

```svelte
<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>
```

- Nested layouts are an array: `export const layout = [AppLayout, SettingsLayout];` (`pages/settings/`).
- `AppLayout` mounts the sidebar (menu from `/api/modules.json`), Topbar, Footer, the Toaster, the confirm
  dialog, and turns flash messages into toasts. Pages never render these themselves.
- Guest pages have no persistent layout; the Auth pages (login, register, two-factor, passcode, lock) wrap their
  content in `<AuthLayout title subtitle>` (`@/frontend/layouts/AuthLayout.svelte`). Its look (`showcase`, `image`,
  `split`, `card`, `muted`, `simple`; picture side) comes from `config/ui.php` `auth.layout` / `auth.image_side` through the
  shared `ui` prop, or the `variant` / `imageSide` props for one screen. The login page gets `canRegister` (self
  sign-up open: `config/auth.php` `registration.enabled`, env `AUTH_REGISTRATION`; new accounts get
  `registration.role`, env `AUTH_REGISTRATION_ROLE`) and links to `/auth/register` only then.

## Props

- Type the page's own props with `interface Props` and destructure them with `$props()`. The controller
  sends only what the page needs; never hidden columns, hashes or tokens.
- Shared props are read from `page` (`import { page } from '@inertiajs/svelte'`), wrapped in `$derived` when
  the template depends on them. Do not use `usePage()`.
- Shared props come from `app/Http/Middleware/HandleInertiaRequests.php` and are typed in
  `resources/frontend/types/app/global.d.ts` (`InertiaConfig.sharedPageProps`); a new shared prop is added in
  both places.

| Prop | Content |
|---|---|
| `name` | app name |
| `auth.user`, `auth.can`, `auth.pin` | signed-in operator (or null); abilities as `permission => true` (lazy); whether the operator set a PIN |
| `flash` | `success` / `error` / `warning` / `info` session messages |
| `userPreferences`, `locale`, `locales` | operator preferences, active and supported locales |
| `app` | `version`, `commit`, `released_at` |
| `sidebarOpen` | sidebar state from the `sidebar_state` cookie |
| `translations` | the active locale's `messages` catalog, a once prop keyed by locale |
| `ui` | `config/ui.php` (`sidebar.variant\|collapsible\|side`, `auth.layout\|image_side`), a once prop typed `UiConfig` (`types/ui.ts`) |
| `pageHeader` | sent by `Controller::render()`, not shared |

### Dates (PATENT RULE)

**The backend formats, the frontend shows verbatim.** Datetimes arrive as `Y-m-d H:i:s` strings. Render them as they are, `—` when null. Never pass them through
`new Date()`, `toLocaleString()`, `Intl.DateTimeFormat` or a hand-made formatter, in tables, details or
forms. `DataTable` already shows raw values. A relative-time widget ("5m ago") is a separate presentation,
not a replacement for the datetime.

## Wayfinder

- Use the generated controller actions; do not hard-code URLs that have a route:

```ts
import OperatorController from '@/frontend/wayfinder/actions/Modules/Operator/Http/Controllers/OperatorController';

OperatorController.index.url();                // '/operator'
OperatorController.edit.url(row.id);
OperatorController.store();                    // { url, method }: the useForm() target
FileManagerController.download.url({ query: { path: entry.path } });
```

- App controllers are under `@/frontend/wayfinder/actions/App/Http/Controllers/...`, module controllers under
  `@/frontend/wayfinder/actions/Modules/<Module>/Http/Controllers/...`. Named-route functions exist in
  `@/frontend/wayfinder/routes/...`; the code uses the controller actions.
- `resources/frontend/{actions,routes,wayfinder}` are generated (git-ignored, never edited). The Vite plugin
  regenerates them on `pnpm run dev` / `pnpm run build`; after changing routes without Vite running, run
  `php artisan wayfinder:generate --path=resources/frontend/wayfinder --with-form`.

## Navigation and forms

- Links to app pages use `<Link href={...}>` from `@inertiajs/svelte`; buttons navigate with
  `router.visit(OperatorController.create.url())`. Never a plain `<a href>` to an app page. File downloads
  are the exception (`window.location.assign(...)` in a handler).
- Forms are a `useForm()` store created with the Wayfinder route and rendered with `AppForm` and the form kit's
  elements; every input is an element and every form button a `ButtonElement` (the `forms` skill). Not the Inertia
  `<Form>` component the Boost skills show:

```svelte
<script lang="ts">
    const form = useForm(OperatorController.store(), { username: '', email: '' });
</script>

<AppForm {form} cancelHref={OperatorController.index.url()} saveShortcut>
    <TextElement name="username" label={t('operator.fields.username')} required />
    <TextElement name="email" type="email" label={t('operator.fields.email')} />
</AppForm>
```

- Never submit a raw `<form>` or post with `fetch` for an Inertia page.
- A form shared by Create and Edit is a partial taking `action: RouteDefinition<'post' | 'put'>` from
  `@/frontend/wayfinder/wayfinder` and building `useForm(() => action, ...)` (`modules/Role/views/partials/RoleForm.svelte`).
- Row actions call `router.delete/patch/post(...)` with `preserveScroll: true` and reload the table in
  `onSuccess` (`void table.reload()`).
- The server answers a mutation with a redirect carrying a flash message
  (`->with('success', __('messages....'))`); `AppLayout` shows it as a toast. Pages do not read `flash`.

## Project composables

| Need | Use | Rule |
|---|---|---|
| Text | `const { t } = useI18n();` then `t('operator.title')`, `t('common.saveTip', { key: 'Ctrl+S' })`, `t('x', { count })` | every user-facing string, including `aria-label`, `title`, toasts and confirm dialogs; keys and catalogs: `i18n` skill |
| Permission | `const can = useCan();` then `can('operator.update')` | the only permission check in the frontend; it only hides UI, the backend enforces (`rbac` skill) |
| Confirmation | `const confirm = useConfirm();` then `if (await confirm({ title, description, confirmText, variant: 'destructive' })) ...` | call `useConfirm()` during init (it reads the layout context); never `window.confirm` |
| Feedback | `const toast = useToast();` then `toast.success(...)`, `toast.error(title, description)` | outcome of a client-side action; server outcomes come as flash |
| Lists | `useTable<Row>({ url, sortColumn, sortDir, filters })` + `<DataTable {table} {columns}>` | columns are `TableColumn<Row>[]` whose `label` is an i18n key; custom cells are snippets; see the docblock of `components/table/DataTable.svelte` |
| Live events | `listenPrivate(channels, event, callback)` from `@/frontend/utils/echo` | call it inside `onMount` and return its cleanup (see `useNotifications.svelte.ts`) |

JSON endpoints outside Inertia use `fetch` with `Accept: application/json`,
`'X-Requested-With': 'XMLHttpRequest'` and `credentials: 'same-origin'`; state-changing requests add
`xsrfHeaders()` from `@/frontend/utils/echo`.

## SSR

SSR is on (`config/inertia.php`): every page and layout also renders in Node, where `window`, `document`,
`localStorage`, `matchMedia` and `requestAnimationFrame` do not exist.

- Never touch browser globals during component init, in `$derived`, in `<script module>`, or in
  `onDestroy` and the teardown code it calls (`onDestroy` also runs on the server). Browser code goes in
  `onMount` (return its cleanup from there), `$effect`, `{@attach}` or event handlers; those never run
  during SSR.
- Use the global timers (`setTimeout`, `clearTimeout`), never `window.setTimeout` / `window.clearTimeout`.
- Module-level code that may run on the server guards itself: `if (typeof window === 'undefined') return ...;`
  (`utils/echo.ts`, `app.ts`). Heavy browser-only libraries are imported lazily (`await import('laravel-echo')`).
- Server and client must render the same markup: no `Date.now()`, `Math.random()` or browser locale
  formatting in the render; such values come from props or are set in `onMount`. Content fetched in the
  browser starts as a skeleton (Dashboard chart).
- After changing code that runs during render, check the SSR bundle: `pnpm run build:ssr`, then
  `node bootstrap/ssr/app.js` and load the page.

## Verification

Every command must finish with zero errors and zero warnings.

```sh
pnpm run types:check                       # props, Wayfinder imports, composables
php artisan test --compact --filter=<Name> # assertInertia on the page and its props
pnpm run build:ssr && node bootstrap/ssr/app.js   # then load the page with INERTIA_SSR_ENABLED=true
```
