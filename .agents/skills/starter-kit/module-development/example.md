# Worked example: a `Brand` module

A trimmed copy of `modules/Role` (table, export, create, edit, delete). Slug `brand`, table `brands`
(`id`, `name`, `active`, timestamps). Read the real Role/Operator files for the parts left out (filters,
RBAC containment, bulk, restore). Style follows the `php-style` skill.

## Model — `app/Models/Brand.php`

```php
<?php

namespace App\Models;

use App\Traits\LogsActivity;
use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A product brand. Writes are audited by LogsActivity.
 *
 * @property int $id
 * @property string $name
 * @property bool $active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'active'])]
class Brand extends Model
{
    use LogsActivity, SerializesDates;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }
}
```

## Routes — `modules/Brand/routes/web.php`

```php
<?php

use Illuminate\Support\Facades\Route;
use Modules\Brand\Http\Controllers\BrandController;

/**
 * Brand management. `/table` and `/export` feed the DataTable.
 */
Route::name('brand.')
    ->prefix('brand')
    ->controller(BrandController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:brand.read');
        Route::get('/table', 'table')->name('table')->middleware('can:brand.read');
        Route::get('/export', 'export')->name('export')->middleware('can:brand.read');
        Route::get('/create', 'create')->name('create')->middleware('can:brand.create');
        Route::post('/', 'store')->name('store')->middleware('can:brand.create');

        Route::prefix('{brand}')->group(function () {
            Route::get('/edit', 'edit')->name('edit')->middleware('can:brand.update');
            Route::put('/', 'update')->name('update')->middleware('can:brand.update');
            Route::delete('/', 'destroy')->name('destroy')->middleware(['can:brand.delete', 'pin.confirm']);
        });
    });
```

## Controller — `modules/Brand/app/Http/Controllers/BrandController.php`

```php
<?php

namespace Modules\Brand\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Brand\Http\Requests\BrandTableRequest;
use Modules\Brand\Http\Requests\SaveBrandRequest;
use Modules\Brand\Services\BrandService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Brand list, export and form. Use cases live in {@see BrandService}.
 */
class BrandController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'brand';

    public function __construct(
        private readonly BrandService $brandService,
    ) {}

    /**
     * Show the brand list; rows come from {@see self::table()}.
     */
    public function index(): Response
    {
        return $this->render('Brand::Index');
    }

    /**
     * One page of the brand DataTable.
     */
    public function table(BrandTableRequest $request): JsonResponse
    {
        $rows = $this->brandService
            ->table($request->filters(), $request->perPage());

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * Download the brands the table currently shows as CSV or XLSX.
     */
    public function export(BrandTableRequest $request): StreamedResponse
    {
        return $this->brandService
            ->export($request->filters(), $request->exportFormat());
    }

    /**
     * Show the create form.
     */
    public function create(): Response
    {
        return $this->render('Brand::Create', [], __('messages.common.create'));
    }

    /**
     * Create the brand and return to the list.
     */
    public function store(SaveBrandRequest $request): RedirectResponse
    {
        $this->brandService
            ->create($request->brandData());

        return redirect()->route('brand.index')->with('success', __('messages.brand.flash.created'));
    }

    /**
     * Show the edit form.
     */
    public function edit(Brand $brand): Response
    {
        $editForm = $this->brandService
            ->editForm($brand);

        return $this->render('Brand::Edit', $editForm, __('messages.common.edit'));
    }

    /**
     * Save the brand and return to the list.
     */
    public function update(SaveBrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brandService
            ->update($brand, $request->brandData());

        return redirect()->route('brand.index')->with('success', __('messages.brand.flash.updated'));
    }

    /**
     * Delete the brand and return to the list.
     */
    public function destroy(Brand $brand): RedirectResponse
    {
        $this->brandService
            ->delete($brand);

        return redirect()->route('brand.index')->with('success', __('messages.brand.flash.deleted'));
    }
}
```

An action that needs the actor (RBAC containment, audit attribution) takes `#[CurrentUser] Operator $actor`
(`Illuminate\Container\Attributes\CurrentUser`) and passes it to the service, as `RoleController` does.

## Service — `modules/Brand/app/Services/BrandService.php`

```php
<?php

namespace Modules\Brand\Services;

use App\Models\Brand;
use App\Services\TableExportService;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Brand\Actions\BrandTableQuery;
use Modules\Brand\Actions\CreateBrand;
use Modules\Brand\Actions\DeleteBrand;
use Modules\Brand\Actions\PaginateBrands;
use Modules\Brand\Actions\UpdateBrand;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Brand use cases: the table and its export, create, update, delete. Attribute changes are audited by the
 * model's LogsActivity trait.
 *
 * @phpstan-type TableFilters array{search: string|null, sortColumn: string|null, sortDir: string|null}
 * @phpstan-type BrandData array{name: string, active: bool}
 */
final readonly class BrandService
{
    /** Module slug: export file name and audit context. */
    public const SLUG = 'brand';

    public function __construct(
        private TableExportService $tableExportService,
        private ConnectionInterface $connectionInterface,
        private BrandTableQuery $brandTableQuery,
        private PaginateBrands $paginateBrands,
        private CreateBrand $createBrand,
        private UpdateBrand $updateBrand,
        private DeleteBrand $deleteBrand,
    ) {}

    /**
     * One page of the brand table.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, Brand>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->brandTableQuery
            ->handle($filters);

        return $this->paginateBrands
            ->handle($query, $perPage);
    }

    /**
     * Every brand the table currently matches, as CSV or XLSX.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        $query = $this->brandTableQuery
            ->handle($filters);

        return $this->tableExportService
            ->download(self::SLUG, $query, [
                'messages.common.name' => fn (Brand $brand): string => $brand->name,
                'messages.common.status' => fn (Brand $brand): string => $this->tableExportService
                    ->activeText($brand->active),
                'messages.common.created' => fn (Brand $brand): mixed => $brand->created_at,
            ], $format);
    }

    /**
     * The edit form props.
     *
     * @return array{brand: array{id: int, name: string, active: bool}}
     */
    public function editForm(Brand $brand): array
    {
        return ['brand' => ['id' => $brand->id, 'name' => $brand->name, 'active' => $brand->active]];
    }

    /**
     * Create a brand.
     *
     * @param  BrandData  $data
     */
    public function create(array $data): Brand
    {
        return $this->connectionInterface
            ->transaction(fn (): Brand => $this->createBrand
                ->handle($data));
    }

    /**
     * Update a brand.
     *
     * @param  BrandData  $data
     */
    public function update(Brand $brand, array $data): void
    {
        $this->connectionInterface
            ->transaction(fn () => $this->updateBrand
                ->handle($brand, $data));
    }

    /**
     * Delete a brand.
     */
    public function delete(Brand $brand): void
    {
        $this->deleteBrand
            ->handle($brand);
    }
}
```

A model without `LogsActivity` (Spatie `Role`, relation syncs) is audited here instead:
`$this->activityLogService` then `->log('updated', $role, $before, $after);` — see `RoleService`.

## Actions — `modules/Brand/app/Actions/`

```php
<?php

namespace Modules\Brand\Actions;

use App\Models\Brand;
use App\Support\TableSort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Builds the query behind the brand DataTable and its export.
 */
final class BrandTableQuery
{
    /** Columns the table may sort by. */
    public const SORTABLE = ['id', 'name', 'active', 'created_at', 'updated_at'];

    /**
     * Brands matching the search, sorted.
     *
     * @param  array{search: string|null, sortColumn: string|null, sortDir: string|null}  $filters
     * @return Builder<Brand>
     */
    public function handle(array $filters): Builder
    {
        $query = Brand::query()
            ->when($filters['search'], fn (Builder $query, string $search) => $query->whereLike('name', "%{$search}%"));

        return TableSort::apply($query, $filters, self::SORTABLE, 'name');
    }
}
```

```php
<?php

namespace Modules\Brand\Actions;

use App\Models\Brand;

/**
 * Inserts a brand.
 */
final class CreateBrand
{
    /**
     * Create the brand from the validated form.
     *
     * @param  array{name: string, active: bool}  $data
     */
    public function handle(array $data): Brand
    {
        return Brand::query()->create($data);
    }
}
```

`PaginateBrands::handle(Builder $query, int $perPage): LengthAwarePaginator` (`return $query->paginate($perPage);`),
`UpdateBrand::handle(Brand $brand, array $data): void` (`$brand->update($data);`) and
`DeleteBrand::handle(Brand $brand): void` (`$brand->delete();`) follow the same shape.

## Requests — `modules/Brand/app/Http/Requests/`

`BrandTableRequest` is `RoleTableRequest` without the `requires_2fa` filter. The form:

```php
<?php

namespace Modules\Brand\Http\Requests;

use App\Models\Brand;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The brand form, for both create and update.
 */
class SaveBrandRequest extends FormRequest
{
    /**
     * The route's `can:brand.create` / `can:brand.update` middleware already gated the request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Brand::class, 'name')->ignore($this->route('brand'))],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The validated form, typed. An unchecked switch means inactive.
     *
     * @return array{name: string, active: bool}
     */
    public function brandData(): array
    {
        return [
            'name' => $this->string('name')->trim()->toString(),
            'active' => $this->boolean('active'),
        ];
    }
}
```

## Page — `modules/Brand/views/Index.svelte`

```svelte
<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { TableColumn } from '@/frontend/composables/useTable.svelte';

    import { router } from '@inertiajs/svelte';
    import { useCan } from '@/frontend/composables/useCan';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import BrandController from '@/frontend/wayfinder/actions/Modules/Brand/Http/Controllers/BrandController';
    import { PageTitle } from '@/frontend/components/page';
    import { SelectElement } from '@/frontend/components/form';
    import { DataTable } from '@/frontend/components/table';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Row {
        id: number;
        name: string;
        active: boolean;
        created_at: string | null;
    }

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();
    const confirm = useConfirm();
    const table = useTable<Row>({
        url: BrandController.index.url(),
        tableUrl: BrandController.table.url(),
        exportUrl: BrandController.export.url(),
        sortColumn: 'name',
        sortDir: 'asc',
        filters: { active: '' },
        filterLabels: {
            active: { label: 'common.status', format: (value) => t(value === '1' ? 'common.active' : 'common.inactive') },
        },
    });

    /**
     * define variable
     */
    const columns: TableColumn<Row>[] = [
        { key: 'name', label: 'common.name' },
        { key: 'created_at', label: 'common.created' },
    ];

    /**
     * delete a brand once confirmed, then reload the rows
     */
    async function destroy(row: Row) {
        const ok = await confirm({
            title: t('brand.confirm.deleteTitle', { name: row.name }),
            confirmText: t('common.delete'),
            variant: 'destructive',
            pin: true,
        });
        if (ok) router.delete(BrandController.destroy.url(row.id), { preserveScroll: true, onSuccess: () => table.reload() });
    }
</script>

<PageTitle title={t('brand.title')} />

<div class="brand-page">
    <DataTable {table} {columns} exportable>
        {#snippet toolbar()}
            {#if can('brand.create')}
                <Button size="sm" onclick={() => router.visit(BrandController.create.url())}>
                    <Icon name="plus" />
                    {t('common.add')}
                </Button>
            {/if}
        {/snippet}
        {#snippet filters()}
            <SelectElement name="active" label={t('common.status')} emptyLabel={t('common.placeholderAll')} options={[{ value: '1', label: t('common.active') }, { value: '0', label: t('common.inactive') }]} />
        {/snippet}
        {#snippet actions({ row })}
            {#if can('brand.delete')}
                <Button size="icon-sm" variant="ghost" aria-label={t('common.delete')} onclick={() => destroy(row)}>
                    <Icon name="trash-2" />
                </Button>
            {/if}
        {/snippet}
    </DataTable>
</div>
```

The `filters` snippet holds plain elements named after the `filters` keys: DataTable puts them in a FieldScope over the
draft `table.filters`. The backend above leaves the filter out: add `active` to `BrandTableRequest` (rule and
`filters()` getter) and `BrandTableQuery` the way `OperatorTableRequest` / `OperatorTableQuery` do.

`Create.svelte` / `Edit.svelte` render a shared `views/partials/BrandForm.svelte` with
`action={BrandController.store()}` / `action={BrandController.update(brand.id)}`: a `useForm(() => action, ...)` store
rendered with `AppForm` and elements only (Save / Cancel from `cancelHref`, or `ButtonElement`s in its `actions`
snippet); copy `modules/Role/views/partials/RoleForm.svelte`.

## Wiring

- `lang/en/messages.php` and `lang/id/messages.php`: a `brand` section (`title`, `flash.created|updated|deleted`,
  `confirm.deleteTitle` with `{name}`).
- `database/seeders/ModuleSeeder.php`: the `brand` menu entry with `'permission' => ['brand.read']`.
- `resources/assets/css/modules/brand.css` (`.brand-page { ... }`), imported in `resources/assets/css/app.css`.
- `tests/Feature/Modules/Brand/BrandControllerTest.php`.
