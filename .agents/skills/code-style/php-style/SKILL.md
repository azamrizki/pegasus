---
name: php-style
description: "PHP code style of this project. Use whenever you create, edit or review any .php file: constructor injection of contracts and the property naming rule, the line break after $this->dependency, imports and aliases, class naming, models (#[Fillable], @property), comments and docblocks, Pest test layout. Triggers: php, class, service, action, controller, model, constructor, inject, facade, docblock, import, alias, Pest, test file."
---

# PHP code style

Pint (`laravel` preset) owns formatting: indentation, spacing, import order. PHPStan (level 7, no
baseline, no ignores) owns types. This file covers what neither tool decides. The two dependency
rules below are enforced by `tests/Unit/Architecture/DependencyStyleTest.php`.

The frontend rules are in the other `code-style` skills: `svelte-style`, `js-style`, `inertia-style`
(including what a controller's `render()` sends to a page) and `tailwind-style`.

## Dependencies: constructor injection of contracts

Services, actions, controllers, middleware and commands receive what they use through the
constructor: our own classes (services, actions) and framework **contracts**
(`Illuminate\Contracts\...`). No facades and no `app()` / `resolve()` / `config()` in those
classes: inject `Application` or `ConfigRepository` instead. The response helpers (`response()`,
`redirect()`, `back()`, `route()`, `__()`) and `now()` (it honours
`Date::use(CarbonImmutable::class)`) are fine. Facades stay fine where nothing is injected:
service providers, route files, migrations, seeders, config, tests and static helpers in
`app/Support`. One exception: the abstract base `Controller::render()` resolves `MenuService`
from the container, because every subclass owns its constructor.

```php
use Illuminate\Contracts\Cache\Repository as CacheRepository;

final readonly class SettingService
{
    public function __construct(
        private StoredSettings $storedSettings,
        private CacheRepository $cacheRepository,
    ) {}
}
```

- In a `final readonly class` promote as `private Type $name`; in any other class as `private readonly Type $name`.
- Contextual attributes are fine when one specific instance is needed: `#[Storage('bucket')] FilesystemAdapter $filesystemAdapter`, `#[CurrentUser] Operator $actor` (method parameter).

### Rule 1: the property is named after its type

The name is the type **as written in the file** (its alias when aliased), lower camel case. No
shortening, no role names.

| Type | Property |
|---|---|
| `RbacService` | `$rbacService` (not `$rbac`) |
| `CacheRepository` (alias) | `$cacheRepository` (not `$cache`) |
| `ConnectionInterface` | `$connectionInterface` |
| `Application` | `$application` |
| `CreateActivityLog` (action) | `$createActivityLog` |

The same naming applies to services and contracts taken by method injection
(`rules(RbacService $rbacService)`). Route-bound models and data parameters keep a name that says
what they are (`Operator $operator`, `#[CurrentUser] Operator $actor`). Promoted `public`
properties are data (events, value objects), not dependencies, and are exempt.

### Rule 2: break the line after the dependency

A call through an injected dependency puts `$this->dependency` at the end of a line and every
`->call()` on its own line below it, one indent deeper:

```php
$settings = $this->cacheRepository
    ->rememberForever(self::CACHE_KEY, fn (): array => $this->storedSettings
        ->handle());

return $this->operatorService
    ->table($request->filters(), $request->perPage());
```

Never `$this->operatorService->table(...)` on one line.

Inside a condition, an argument list, an array item, a `match` arm, a ternary or string
interpolation, **extract the call to a well-named variable first** and use the variable:

```php
$isSuperAdmin = $this->rbacService
    ->isSuperAdmin($actor);

if ($isSuperAdmin) {
    return true;
}

$rows = $this->operatorService
    ->table($filters, $perPage);

return response()->json(['success' => true, 'data' => $rows]);
```

An arrow function body is an expression of its own: break inside it, do not extract it.
Chains that do not start at an injected dependency (query builders, collections, `Route::`,
`response()`) keep their current layout.

## Imports and names

- One `use` per line, no group `use {}`, no fully qualified names inline. Pint sorts them.
- Name our classes with their kind as suffix so an import never needs an alias:
  `OperatorService`, `OperatorController`, `StoreOperatorRequest`, `OperatorServiceProvider`.
  A class whose short name collides with a framework or vendor class we import is renamed, not
  aliased. One class per short name inside the project (no two `RolePermissionNames`).
- Aliases are allowed only for a vendor collision we cannot rename, always with this vocabulary:

| Import | Alias |
|---|---|
| `Illuminate\Contracts\Cache\Repository` | `CacheRepository` |
| `Illuminate\Contracts\Config\Repository` | `ConfigRepository` (never the concrete `Illuminate\Config\Repository`) |
| `Illuminate\Contracts\Auth\Factory` | `AuthFactory` |
| `Illuminate\Contracts\Validation\Factory` | `ValidationFactory` |
| `Illuminate\Database\Eloquent\Builder` / `Illuminate\Database\Query\Builder` | `EloquentBuilder` / `QueryBuilder`, only in a file that uses both |
| `Illuminate\Database\Eloquent\Collection` | `EloquentCollection`, only next to `Illuminate\Support\Collection` |
| `Illuminate\Foundation\Auth\User` | `Authenticatable` (Laravel skeleton) |
| `Illuminate\Foundation\Testing\TestCase` | `BaseTestCase` (Laravel skeleton) |
| `Inertia\Testing\AssertableInertia` | `Assert` (Inertia docs) |
| `Spatie\Permission\Models\Role` / `Permission` | `SpatieRole` / `SpatiePermission` |

## Modules

Every module provider extends `App\Providers\BaseModuleServiceProvider`, which loads
`routes/web.php` in the `web` group. Modules have no RouteServiceProvider or EventServiceProvider.

## Models

Laravel 13 core style, like the skeleton's `User`: `#[Fillable]`, `#[Hidden]`, `#[Scope]`,
`#[WithoutTimestamps]` attributes, a `@property` block for the columns, `casts()` as a method.

## Comments and docblocks

- English, `/** */` only, never `//` or `#`.
- Every class gets a docblock saying what it is responsible for; every method gets one.
- Keep every tag PHPStan needs (`@param`/`@return` array shapes, `@var` on properties, `@throws`,
  `@phpstan-type`). Never inline `@var` to silence PHPStan.
- A docblock must be true: when code changes, fix the docblock in the same change. Remove names
  from other projects (`Rbac::`, `TableExport::`) and behaviour that no longer exists.

## Tests (Pest)

Follow the `testing-best-practices` skill. In this project:

- One file per class under test, at the class's path: `OperatorController` →
  `tests/Feature/Modules/Operator/OperatorControllerTest.php`, `RbacService` →
  `tests/Feature/Services/RbacServiceTest.php`.
- One declaration style per file: `it()` for behaviour (verb phrase), `test()` only for a declarative fact.
- A file covering several actions of a controller groups them with `describe('index')`,
  `describe('store')`, ...; a file covering one flow does not use `describe()`.
- Cases that differ only in input are one test with a dataset.
- Shared setup in the file's own helper functions with a docblock, or `beforeEach()`.

## Verification

Every command must finish with zero errors and zero warnings. Per task run only the scope of the change; `composer test`
(the whole suite) runs before a release only (the `release` skill).

```sh
vendor/bin/pint --dirty --format agent      # format the files you changed
vendor/bin/phpstan analyse <changed paths>  # level 7, no baseline
php artisan test --compact --filter=<Name>  # the tests of the changed classes (+ --filter=Architecture)
composer test                               # before a release only: pint --test, phpstan, the whole suite
```
