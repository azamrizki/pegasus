---
name: rbac
description: "Roles, permissions and access checks in this project (spatie/laravel-permission + App\\Services\\RbacService). Use when gating a route or button, adding a permission, building any form that assigns roles or grants permissions, touching the Role, Permission, Operator or Module modules, the PermissionMatrix, useCan(), superadmin, two-factor enforcement (requires_2fa, ForceTwoFactor), PIN confirmation of sensitive routes (pin.confirm) and the lock screen, impersonation (sign in as an operator), or the Horizon/Telescope gates. Triggers: can:, permission, role, superadmin, grant, assignable, containment, 403, 2FA required, PIN, pin.confirm, lock screen, impersonate."
---

# RBAC

Spatie `laravel-permission` with the app's own `App\Models\Role` / `App\Models\Permission` (`config/permission.php`).
Accounts are `App\Models\Operator` (`HasRoles`). Module structure and the slug rule are in the `module-development` skill.

## Where each check lives

| Question | Answer from |
|---|---|
| May this operator open this route? | route middleware `->middleware('can:<slug>.<action>')`, actions `read`, `create`, `update`, `delete` |
| May this operator grant / assign / edit this? | `App\Services\RbacService`, called from the **service** |
| Is this option offered and accepted? | the same `RbacService` list, used for the picker **and** in the FormRequest `Rule::in()` |
| Show this button? | `useCan()` in Svelte |

Creating a permission gates nothing by itself: the route still needs its own `can:` middleware.

## RbacService — the single authority

Never re-derive a grant scope inline (no hand-written `hasRole('superadmin')`, no own permission diffs); call the service.
It is bound `scoped` in `AppServiceProvider::register()`, so its per-actor memo lives for one request and is shared by
middleware, FormRequests and services. Constants: `RbacService::SUPERADMIN` (`'superadmin'`),
`RbacService::MODULE_ACTIONS` (`['read', 'create', 'update', 'delete']`).

| Method | Use |
|---|---|
| `isSuperAdmin(?Operator $actor): bool` | the one definition of the bypass condition |
| `abilities(?Operator $actor): array<string, bool>` | `name => true` map shared as `auth.can`; a superadmin gets the whole catalogue |
| `grantablePermissionNames(?Operator $actor): Collection<int, string>` | `Rule::in()` source for `permissions.*`; the actor's own permissions, everything for superadmin |
| `grantablePermissions(?Operator $actor): EloquentCollection<Permission>` | picker rows (id, name) restricted to the same set |
| `assignableRoles(?Operator $actor): EloquentCollection<Role>` | roles whose permissions are a subset of the actor's; `superadmin` never, except for a superadmin |
| `canManageRole(?Operator $actor, Role $role): bool` / `ensureCanManageRole(Operator $actor, Role $role): void` | false when the role holds a permission the actor lacks (saving would silently strip it) |
| `canManageOperator(?Operator $actor, Operator $operator): bool` / `ensureCanManageOperator(Operator $actor, Operator $operator): void` | false when the target holds a role the actor cannot assign **or a direct permission the actor cannot grant** |
| `requiresTwoFactor(Operator $operator): bool` | any of the operator's roles has `requires_2fa` |
| `provisionModulePermissions(Module $module, array $actions = self::MODULE_ACTIONS): bool` | gives a menu entry built in the UI its own namespace (below) |
| `menuRows(): list<array{label, slug, depth}>` | sidebar-ordered rows for the PermissionMatrix "by module" view |
| `permissionSlug(Module $module): ?string` | namespace a menu entry owns, from the first name in its `permission` array |
| `forgetCache(): void` | flush Spatie's permission cache (kept 24h) and the memo; call after every role/permission write |

`ensure*` methods throw `Illuminate\Auth\Access\AuthorizationException` (rendered as 403).

## Superadmin

`AppServiceProvider::configureAuthorization()` registers `Gate::before` returning `true` for an `Operator` with the
`superadmin` role, so every `can:` passes. `abilities()` mirrors it for the frontend, so the UI never hides what the backend
would serve. Nobody but a superadmin can assign `superadmin`, and nobody edits or deletes the `superadmin` role
(`RoleService::ensureEditable()`).

## Containment (PATENT RULE)

**A non-superadmin may only hand out what it already holds.** For every form that grants access:

1. **Filter the options server-side**: the service builds the picker from `assignableRoles()` / `grantablePermissions()`
   (`OperatorService::formOptions()`, `RoleService::formOptions()`).
2. **Validate against the same list**: the FormRequest takes `RbacService $rbacService` in `rules()` and uses
   `Rule::in(...)` on that list (`StoreOperatorRequest`, `UpdateOperatorRequest`, `SaveRoleRequest`).
3. **Check again in the service** before writing (`ensureCanManageRole`, `ensureCanManageOperator`, `RoleService::ensureGrantable()`),
   so every caller, not only the HTTP form, is contained. Guard `edit`, `update`, `destroy`, `restore` and every row of a bulk action.
4. To hide row actions the backend would refuse, compute the flag in the service from `canManage*()` (Role table rows carry
   `manageable`); the page never re-derives it.

Filtering only the UI is not a control.

## Frontend

- `useCan()` (`resources/frontend/composables/useCan.ts`) is the only permission check in Svelte:
  `const can = useCan();` then `{#if can('operator.update')}`. Never read `page.props.auth.can` by hand or declare a local `can()`.
- `auth.can` is shared lazily by `HandleInertiaRequests` from `RbacService::abilities()`. The menu tree at `/api/modules.json`
  carries no roles or permissions.
- `<PermissionMatrixElement name="permissions" items=… modules=… />` (form kit element over
  `components/form/controls/PermissionMatrix.svelte`) renders `resource.action` checkboxes bound to the form field. Pass `modules` (from
  `RbacService::menuRows()`) to unlock the "by module" view; its trailing "other" group (`permission.matrix.other`) lists
  permissions no menu entry claims and must stay, because a permission hidden from the matrix is stripped on the next save.
  Without `modules` it shows the plain resource view. Feed `items` from `grantablePermissions()` only.

## One menu = one permission namespace

A menu entry owns `<slug>.read/create/update/delete`. Two ways create them:

- **In code**: a `database/seeders/ModuleSeeder.php` entry with `'permission' => ['<slug>.read']`; `RolePermissionSeeder` derives the
  slug, creates the four names, syncs `superadmin` = all and `operator` = every `.read`. Slugs without a menu entry go in
  `RolePermissionSeeder::$extraSlugs`. The seeders run under `WithoutModelEvents`, so they call
  `PermissionRegistrar::forgetCachedPermissions()` themselves.
- **In the UI** (Module form): `ModuleService` calls `RbacService::provisionModulePermissions()` after creating an entry that has a
  URL or route name, is not external and got no permissions picked by hand. It creates the names, flushes Spatie's cache, gives them to
  `superadmin` only (giving them to the creator's role would be a silent escalation) and points the menu at `<alias>.read`.

Permissions are **never renamed**: `can:<slug>.<action>` is spelled out in route files, so a rename leaves the route gated by a
permission nobody holds. Deleting a menu entry leaves its permissions; remove dead ones from the Permission UI.

## Two-factor enforcement

`roles.requires_2fa` (boolean, set on the Role form). The global `ForceTwoFactor` web middleware redirects a signed-in operator
without `totp_confirmed_at` to `auth.two-factor.setup` when `RbacService::requiresTwoFactor()` is true; JSON requests, the setup
routes and `auth.logout` pass through.

## PIN confirmation and lock screen

An operator may set a 6-digit PIN (`/settings/pin`, `App\Services\PinService`). It is the second sign-in step when the operator
has no authenticator (a role with `requires_2fa` still forces the authenticator), it unlocks the lock screen, and it confirms
sensitive actions:

- Route: add the `pin.confirm` middleware after `can:` — `->middleware(['can:brand.delete', 'pin.confirm'])`. Operators without
  a PIN pass; others need a confirmation from the last 120 seconds, which the request uses up (one confirmation, one action).
  Without one the middleware redirects back with an `error` flash (423 for JSON).
- Page: `confirm({ ..., pin: true })`. The dialog posts the PIN to `auth.pin.confirm` and only resolves `true` once it is accepted.
- Lock: `EnsureScreenUnlocked` (web group) keeps a locked session on `auth.lock`; JSON calls get 423. `IdleLock` in AppLayout locks
  after the operator's `lock_after` preference (minutes, 0 = never).

## Impersonation

A superadmin may "Sign in as this operator" (Operator row menu, `tabler:spy`; `POST /operator/{id}/impersonate`,
`operator.impersonate`, `can:operator.update` + `pin.confirm`). `App\Services\ImpersonationService` is the authority:
`canImpersonate()` (actor superadmin per `RbacService::isSuperAdmin()`; target someone else, not superadmin, active, not
blocked, not archived) feeds the table's per-row `impersonable` flag and is checked again by `start()`, which also refuses
nesting. The switch is not a sign-in: the session guard is pointed at the target (no `Login` event, no `login` row, no
last-login stamp, no 2FA/PIN challenge), the session id rotates on start and leave (the CSRF token stays), and the session
key `impersonation` holds the impersonator's id, name, username, start time and its `password_hash_web` from before the
switch. `POST /impersonate/leave` (`impersonate.leave`) switches back and opens the Operator page; when the impersonator
was blocked, deactivated, archived, deleted or changed its password meanwhile, the session is signed out instead.
`EndExpiredImpersonation` (first web middleware) ends it after `auth.impersonation.minutes` (env `AUTH_IMPERSONATION_MINUTES`,
60): page visits and posts go to the Operator page with a warning (a post is never replayed as the superadmin), JSON reads
go on as the superadmin, JSON writes get a 409. Signing out while impersonating ends it and signs the superadmin out too.
Audit: `impersonated` / `impersonation_ended` (`context.reason` = `left` / `expired` / `logout`) under the impersonator,
subject the target, both in `OperatorLog::AUTH_EVENTS`; every row written meanwhile carries `context.impersonator_id`.
`auth.impersonator` (`{name, username, started_at, since}` or null) drives the amber banner above the Topbar
(`layouts/parts/ImpersonationBanner.svelte`). Meanwhile `ForceTwoFactor` lets the session through, and the screen cannot
be locked (`canLock()` in `utils/lock.ts`, `PinService::lock()` refuses); `pin.confirm` still asks for the target's PIN.

## Vendor dashboards

- Horizon: `HorizonServiceProvider` defines `viewHorizon` as `$operator?->can('horizon.read')`. The in-app GUI
  (`/monitor/horizon`, Monitoring module) is gated `can:horizon.read`, job retry `can:horizon.update`.
- Telescope: `TelescopeServiceProvider` defines `viewTelescope` as superadmin only (outside `local`).

## Tests

Build actors with `Operator::factory()->withPermissions([...])->create()`. For a grant form, test that an option outside the actor's
scope is rejected by validation **and** refused by the service, and that a superadmin sees everything.

## Verification

```sh
php artisan test --compact --filter=RbacServiceTest           # the authority itself
php artisan test --compact --filter=<Module>ControllerTest     # 403 without the permission, containment on grant forms
composer test                                                 # before a release only: pint, phpstan, the whole suite
```
