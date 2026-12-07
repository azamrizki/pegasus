<?php

namespace Modules\Role\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Role;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Role\Http\Requests\RoleTableRequest;
use Modules\Role\Http\Requests\SaveRoleRequest;
use Modules\Role\Services\RoleService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Role list, export and form. RBAC containment (superadmin role, roles above the operator, permissions he
 * does not hold) is enforced by RoleService.
 */
class RoleController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'role';

    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    /**
     * Show the role list; rows come from {@see self::table()}.
     */
    public function index(): Response
    {
        return $this->render('Role::Index');
    }

    /**
     * One page of the role DataTable, with the table summary.
     */
    public function table(RoleTableRequest $request, #[CurrentUser] Operator $actor): JsonResponse
    {
        $rows = $this->roleService
            ->table($actor, $request->filters(), $request->perPage());

        $summary = $this->roleService
            ->tableSummary($request->filters());

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Download the roles the table currently shows as CSV or XLSX.
     */
    public function export(RoleTableRequest $request): StreamedResponse
    {
        return $this->roleService
            ->export($request->filters(), $request->exportFormat());
    }

    /**
     * Show the create form.
     */
    public function create(#[CurrentUser] Operator $actor): Response
    {
        $formOptions = $this->roleService
            ->formOptions($actor);

        return $this->render('Role::Create', $formOptions, __('messages.common.create'));
    }

    /**
     * Create the role and return to the list.
     *
     * @throws AuthorizationException
     */
    public function store(SaveRoleRequest $request, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->roleService
            ->create($actor, $request->roleData());

        return redirect()->route('role.index')->with('success', __('messages.role.flash.created'));
    }

    /**
     * Show the edit form.
     *
     * @throws AuthorizationException
     */
    public function edit(Role $role, #[CurrentUser] Operator $actor): Response
    {
        $editForm = $this->roleService
            ->editForm($actor, $role);

        return $this->render('Role::Edit', $editForm, __('messages.common.edit'));
    }

    /**
     * Save the role and return to the list.
     *
     * @throws AuthorizationException
     */
    public function update(SaveRoleRequest $request, Role $role, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->roleService
            ->update($actor, $role, $request->roleData());

        return redirect()->route('role.index')->with('success', __('messages.role.flash.updated'));
    }

    /**
     * Delete the role and return to the list.
     *
     * @throws AuthorizationException
     */
    public function destroy(Role $role, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->roleService
            ->delete($actor, $role);

        return redirect()->route('role.index')->with('success', __('messages.role.flash.deleted'));
    }
}
