<?php

namespace Modules\Module\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Module\Http\Requests\ModuleGroupRequest;
use Modules\Module\Http\Requests\TableRequest;
use Modules\Module\Services\ModuleGroupService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menu groups: list, export, create, edit, archive and restore.
 */
class ModuleGroupController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'module-group';

    public function __construct(
        private readonly ModuleGroupService $groupService,
    ) {}

    /**
     * Show the DataTable page.
     */
    public function index(): Response
    {
        return $this->render('Module::group/Index');
    }

    /**
     * One page of rows as `{ success: true, data: <paginator> }`.
     */
    public function table(TableRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->groupService->table($request->filters(), $request->perPage()),
        ]);
    }

    /**
     * Download the rows the table currently matches.
     */
    public function export(TableRequest $request): StreamedResponse
    {
        return $this->groupService->export($request->filters(), $request->exportFormat());
    }

    /**
     * Show the create form.
     */
    public function create(): Response
    {
        return $this->render('Module::group/Create', [], __('messages.moduleGroup.create.title'));
    }

    /**
     * Create a group at the end of the menu.
     */
    public function store(ModuleGroupRequest $request): RedirectResponse
    {
        $this->groupService->create($request->groupData());

        return redirect()->route('module-group.index')->with('success', __('messages.moduleGroup.flash.created'));
    }

    /**
     * Show the edit form.
     */
    public function edit(int $id): Response
    {
        $group = $this->groupService->editable($id);

        return $this->render('Module::group/Edit', ['group' => $group], $group['label']);
    }

    /**
     * Save the edit form.
     */
    public function update(ModuleGroupRequest $request, int $id): RedirectResponse
    {
        $this->groupService->update($id, $request->groupData());

        return redirect()->route('module-group.index')->with('success', __('messages.moduleGroup.flash.updated'));
    }

    /**
     * Archive a live group, or permanently delete an archived one.
     */
    public function destroy(int $id): RedirectResponse
    {
        $result = $this->groupService->destroy($id);

        if ($result === 'has_modules') {
            return back()->with('error', __('messages.moduleGroup.flash.hasModules'));
        }

        return back()->with('success', __("messages.moduleGroup.flash.{$result}"));
    }

    /**
     * Restore an archived group.
     */
    public function restore(int $id): RedirectResponse
    {
        $this->groupService->restore($id);

        return back()->with('success', __('messages.moduleGroup.flash.restored'));
    }
}
