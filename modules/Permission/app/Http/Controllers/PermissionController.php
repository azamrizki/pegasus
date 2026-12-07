<?php

namespace Modules\Permission\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Permission\Http\Requests\PermissionTableRequest;
use Modules\Permission\Http\Requests\SavePermissionRequest;
use Modules\Permission\Services\PermissionService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Permission list, export and form.
 */
class PermissionController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'permission';

    public function __construct(
        private readonly PermissionService $permissionService,
    ) {}

    /**
     * Show the permission list; rows come from {@see self::table()}.
     */
    public function index(): Response
    {
        return $this->render('Permission::Index');
    }

    /**
     * One page of the permission DataTable, with the table summary.
     */
    public function table(PermissionTableRequest $request): JsonResponse
    {
        $rows = $this->permissionService
            ->table($request->filters(), $request->perPage());

        $summary = $this->permissionService
            ->tableSummary($request->filters());

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Download the permissions the table currently shows as CSV or XLSX.
     */
    public function export(PermissionTableRequest $request): StreamedResponse
    {
        return $this->permissionService
            ->export($request->filters(), $request->exportFormat());
    }

    /**
     * Show the create form.
     */
    public function create(): Response
    {
        return $this->render('Permission::Create', [], __('messages.common.create'));
    }

    /**
     * Create the permission and return to the list.
     */
    public function store(SavePermissionRequest $request): RedirectResponse
    {
        $this->permissionService
            ->create($request->permissionName());

        return redirect()->route('permission.index')->with('success', __('messages.permission.flash.created'));
    }

    /**
     * Show the edit form.
     */
    public function edit(Permission $permission): Response
    {
        $editForm = $this->permissionService
            ->editForm($permission);

        return $this->render('Permission::Edit', $editForm, __('messages.common.edit'));
    }

    /**
     * Rename the permission and return to the list.
     */
    public function update(SavePermissionRequest $request, Permission $permission): RedirectResponse
    {
        $this->permissionService
            ->update($permission, $request->permissionName());

        return redirect()->route('permission.index')->with('success', __('messages.permission.flash.updated'));
    }

    /**
     * Delete the permission and return to the list.
     */
    public function destroy(Permission $permission): RedirectResponse
    {
        $this->permissionService
            ->delete($permission);

        return redirect()->route('permission.index')->with('success', __('messages.permission.flash.deleted'));
    }
}
