<?php

namespace Modules\Operator\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Services\ImpersonationService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Modules\Operator\Http\Requests\BulkOperatorRequest;
use Modules\Operator\Http\Requests\OperatorTableRequest;
use Modules\Operator\Http\Requests\StoreOperatorRequest;
use Modules\Operator\Http\Requests\UpdateOperatorRequest;
use Modules\Operator\Services\OperatorService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Operator accounts: the DataTable page and its JSON/export endpoints, the create and edit
 * forms, archive, restore and bulk actions, and signing in as an operator. Use cases and RBAC
 * containment live in {@see OperatorService}, impersonation in {@see ImpersonationService}.
 */
class OperatorController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'operator';

    public function __construct(
        private readonly OperatorService $operatorService,
        private readonly ImpersonationService $impersonationService,
    ) {}

    /**
     * Show the operator table, with how long signing in as an operator lasts (the confirm dialog says it).
     */
    public function index(): Response
    {
        $minutes = $this->impersonationService
            ->minutes();

        return $this->render('Operator::Index', ['impersonationMinutes' => $minutes]);
    }

    /**
     * One page of rows for the DataTable, with the table summary.
     */
    public function table(OperatorTableRequest $request, #[CurrentUser] Operator $actor): JsonResponse
    {
        $rows = $this->operatorService
            ->table($actor, $request->filters(), $request->perPage());

        $summary = $this->operatorService
            ->tableSummary($request->filters());

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Every row the table currently matches, as CSV or XLSX.
     */
    public function export(OperatorTableRequest $request): StreamedResponse
    {
        return $this->operatorService
            ->export($request->filters(), $request->exportFormat());
    }

    /**
     * Show the create form with the roles and permissions the actor may hand out.
     */
    public function create(#[CurrentUser] Operator $actor): Response
    {
        $formOptions = $this->operatorService
            ->formOptions($actor);

        return $this->render('Operator::Create', $formOptions, __('messages.operator.addTitle'));
    }

    /**
     * Create an operator.
     */
    public function store(StoreOperatorRequest $request, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->operatorService
            ->create($actor, $request->operatorData());

        return redirect()->route('operator.index')->with('success', __('messages.operator.flash.created'));
    }

    /**
     * Show the edit form of an operator the actor may manage.
     */
    public function edit(Operator $operator, #[CurrentUser] Operator $actor): Response
    {
        $editable = $this->operatorService
            ->editable($actor, $operator);
        $formOptions = $this->operatorService
            ->formOptions($actor);

        return $this->render('Operator::Edit', [
            'operator' => $editable,
            ...$formOptions,
        ], $operator->username);
    }

    /**
     * Save the edit form.
     */
    public function update(UpdateOperatorRequest $request, Operator $operator, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->operatorService
            ->update($actor, $operator, $request->operatorData());

        return redirect()->route('operator.index')->with('success', __('messages.operator.flash.updated'));
    }

    /**
     * Archive a live operator, or delete an archived one permanently.
     */
    public function destroy(int $id, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $purged = $this->operatorService
            ->destroy($actor, $id);

        return redirect()->route('operator.index')
            ->with('success', __($purged ? 'messages.operator.flash.deleted' : 'messages.operator.flash.archived'));
    }

    /**
     * Bring an archived operator back.
     */
    public function restore(int $id, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->operatorService
            ->restore($actor, $id);

        return redirect()->route('operator.index')->with('success', __('messages.operator.flash.restored'));
    }

    /**
     * Apply a bulk action to the selected rows and report how many it reached.
     */
    public function bulk(BulkOperatorRequest $request, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $ids = $request->ids();
        $applied = $this->operatorService
            ->bulk($actor, $ids, $request->type(), $request->boolean('active'));
        $message = __('messages.operator.flash.bulk');

        return redirect()->route('operator.index')->with('success', strtr(is_string($message) ? $message : '', [
            '{applied}' => (string) $applied,
            '{total}' => (string) count($ids),
        ]));
    }

    /**
     * Sign in as another operator (superadmin only, PIN confirmed by the route) and open the dashboard.
     */
    public function impersonate(int $id, Request $request, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $this->impersonationService
            ->start($actor, $id, $request);

        return redirect()->route('home');
    }

    /**
     * Switch back from an impersonated operator to the superadmin, on the Operator page; to the login
     * page when the superadmin's own account can no longer be used.
     */
    public function stopImpersonating(Request $request): RedirectResponse
    {
        $restored = $this->impersonationService
            ->leave($request);

        if (! $restored) {
            return redirect()->route('auth.login')->with('error', __('messages.impersonate.flash.signedOut'));
        }

        return redirect()->route('operator.index')->with('success', __('messages.impersonate.flash.left'));
    }
}
