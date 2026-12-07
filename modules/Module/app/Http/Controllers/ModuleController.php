<?php

namespace Modules\Module\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Module\Http\Requests\ModuleRequest;
use Modules\Module\Http\Requests\ReorderModuleRequest;
use Modules\Module\Http\Requests\TableRequest;
use Modules\Module\Services\ModuleService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu entries: list, export, create, edit, archive and restore, and the sort page.
 */
class ModuleController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'module';

    public function __construct(
        private readonly ModuleService $moduleService,
    ) {}

    /**
     * Show the DataTable page.
     */
    public function index(): Response
    {
        return $this->render('Module::module/Index');
    }

    /**
     * One page of rows with the table summary, as `{ success: true, data: <paginator>, summary: {unfiltered, totals} }`.
     */
    public function table(TableRequest $request): JsonResponse
    {
        $rows = $this->moduleService
            ->table($request->filters(), $request->perPage());

        $summary = $this->moduleService
            ->tableSummary($request->filters());

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Download the rows the table currently matches.
     */
    public function export(TableRequest $request): StreamedResponse
    {
        return $this->moduleService
            ->export($request->filters(), $request->exportFormat());
    }

    /**
     * Show the sort page.
     */
    public function sort(): Response
    {
        $groups = $this->moduleService
            ->sortTree();

        return $this->render('Module::module/Sort', ['groups' => $groups], __('messages.module.sort.title'));
    }

    /**
     * Save a new sibling order for one level of the menu.
     */
    public function reorder(ReorderModuleRequest $request): RedirectResponse
    {
        $this->moduleService
            ->reorder($request->scope(), $request->containerId(), $request->orderedIds());

        return back()->with('success', __('messages.module.flash.reordered'));
    }

    /**
     * Show the create form.
     */
    public function create(): Response
    {
        $formOptions = $this->moduleService
            ->formOptions();

        return $this->render('Module::module/Create', $formOptions, __('messages.module.create.title'));
    }

    /**
     * Create an entry; a routed one with no permission picked gets its own permission namespace.
     */
    public function store(ModuleRequest $request): RedirectResponse
    {
        ['module' => $module, 'provisioned' => $provisioned] = $this->moduleService
            ->create($request->moduleData());

        $message = $provisioned
            ? __('messages.module.flash.createdWithPermissions', ['alias' => (string) $module->alias])
            : __('messages.module.flash.created');

        return redirect()->route('module.index')->with('success', $message);
    }

    /**
     * Show the edit form.
     */
    public function edit(int $id): Response
    {
        $module = $this->moduleService
            ->editable($id);
        $formOptions = $this->moduleService
            ->formOptions($id);

        return $this->render('Module::module/Edit', ['module' => $module, ...$formOptions], $module['label']);
    }

    /**
     * Save the edit form.
     */
    public function update(ModuleRequest $request, int $id): RedirectResponse
    {
        $this->moduleService
            ->update($id, $request->moduleData());

        return redirect()->route('module.index')->with('success', __('messages.module.flash.updated'));
    }

    /**
     * Archive a live entry, or permanently delete an archived one.
     */
    public function destroy(int $id): RedirectResponse
    {
        $result = $this->moduleService
            ->destroy($id);

        if ($result === 'has_children') {
            return back()->with('error', __('messages.module.flash.hasChildren'));
        }

        return back()->with('success', __("messages.module.flash.{$result}"));
    }

    /**
     * Restore an archived entry.
     */
    public function restore(int $id): RedirectResponse
    {
        $this->moduleService
            ->restore($id);

        return back()->with('success', __('messages.module.flash.restored'));
    }
}
