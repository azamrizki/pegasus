<?php

namespace Modules\Notification\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Operator;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;
use Modules\Notification\Http\Requests\NotificationTableRequest;
use Modules\Notification\Http\Requests\SendNotificationRequest;
use Modules\Notification\Services\NotificationMonitorService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Notification monitoring: delivery figures, the list of everything emitted with its read progress, the read
 * receipts of one notification, and the compose form that sends new ones.
 */
class NotificationController extends Controller
{
    /** Module alias in the `modules` table: drives the auto-resolved page header. */
    protected ?string $moduleAlias = 'notification';

    public function __construct(
        private readonly NotificationMonitorService $notificationMonitorService,
    ) {}

    /**
     * Show the monitoring page with its figures; rows come from {@see self::table()}.
     */
    public function index(): Response
    {
        $stats = $this->notificationMonitorService
            ->stats();

        return $this->render('Notification::Index', $stats);
    }

    /**
     * One page of the notification DataTable, with the table summary.
     */
    public function table(NotificationTableRequest $request): JsonResponse
    {
        $rows = $this->notificationMonitorService
            ->table($request->filters(), $request->perPage());

        $summary = $this->notificationMonitorService
            ->tableSummary($request->filters());

        return response()->json([
            'success' => true,
            'data' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Download the notifications the table currently shows as CSV or XLSX.
     */
    public function export(NotificationTableRequest $request): StreamedResponse
    {
        return $this->notificationMonitorService
            ->export($request->filters(), $request->exportFormat());
    }

    /**
     * The monitoring figures, refreshable without a page visit.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->notificationMonitorService
            ->stats();

        return response()->json(['success' => true, ...$stats]);
    }

    /**
     * One notification with who has read it and who has not.
     */
    public function show(Notification $notification): JsonResponse
    {
        $detail = $this->notificationMonitorService
            ->detail($notification);

        return response()->json(['success' => true, ...$detail]);
    }

    /**
     * Show the compose form.
     */
    public function create(): Response
    {
        $composeOptions = $this->notificationMonitorService
            ->composeOptions();

        return $this->render('Notification::Create', $composeOptions, __('messages.notifications.compose.title'));
    }

    /**
     * Send the notification and return to the list.
     */
    public function store(SendNotificationRequest $request, #[CurrentUser] Operator $actor): RedirectResponse
    {
        $sent = $this->notificationMonitorService
            ->send($actor, $request->notificationData());

        if ($sent === 0) {
            return back()->with('warning', __('messages.notifications.flash.noRecipients'));
        }

        return redirect()->route('notification.index')->with('success', __('messages.notifications.flash.sent'));
    }

    /**
     * Delete the notification and return to the list.
     */
    public function destroy(Notification $notification): RedirectResponse
    {
        $this->notificationMonitorService
            ->delete($notification);

        return redirect()->route('notification.index')->with('success', __('messages.notifications.flash.deleted'));
    }
}
