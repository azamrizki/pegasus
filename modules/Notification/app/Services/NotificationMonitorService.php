<?php

namespace Modules\Notification\Services;

use App\Models\Notification;
use App\Models\NotificationRead;
use App\Models\Operator;
use App\Services\ActivityLogService;
use App\Services\DisplayTimezoneService;
use App\Services\NotificationService;
use App\Services\TableExportService;
use App\Services\TableSummaryService;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Notification\Actions\CountRecipients;
use Modules\Notification\Actions\DeleteNotification;
use Modules\Notification\Actions\NotificationAudience;
use Modules\Notification\Actions\NotificationCounts;
use Modules\Notification\Actions\NotificationTableQuery;
use Modules\Notification\Actions\OperatorIdsWithRoles;
use Modules\Notification\Actions\PaginateNotifications;
use Modules\Notification\Actions\RecipientOptions;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Notification monitoring and broadcasting, the delivery side of the notification library: lists everything
 * that was emitted, reports how far each one reached (how many operators opened a global broadcast, which
 * targeted messages are still unread), sends new ones through {@see NotificationService} and deletes them.
 *
 * @phpstan-type TableFilters array{search: string|null, type: string|null, target: string|null, unread: true|null, sortColumn: string|null, sortDir: string|null}
 *
 * @phpstan-import-type Summary from TableSummaryService
 *
 * @phpstan-type TableRow array{id: int, type: string, icon: string, title: string, description: string|null, link: string|null, target: string, recipient: string|null, reads_count: int, audience: int, created_at: string|null}
 * @phpstan-type Stats array{total: int, last_24h: int, recipients: int, global_total: int, global_reads: int, global_deliveries: int, global_pending: int, global_read_rate: float, global_fully_read: int, operator_total: int, operator_unread: int, operator_read: int, by_type: list<array{type: string, count: int}>}
 * @phpstan-type Member array{id: int, name: string, username: string|null, read_at?: string|null}
 * @phpstan-type Detail array{notification: array{id: int, type: string, icon: string, title: string, description: string|null, link: string|null, target: string, operator_id: int|null, data: array<string, mixed>|null, read: bool, created_at: string|null, creator: string|null, recipient: string|null, audience: int, read_count: int}, readers: list<Member>, pending: list<Member>}
 * @phpstan-type SendData array{type: string, title: string, description: string|null, icon: string|null, link: string|null, target: string, operators: list<int>, roles: list<string>}
 * @phpstan-type ComposeOptions array{operators: list<array{value: int, label: string}>, roles: list<string>, types: list<string>}
 */
final readonly class NotificationMonitorService
{
    /** Module slug: export file name and audit context. */
    public const SLUG = 'notification';

    /** Cap on the reader and pending lists of the detail drawer. */
    public const AUDIENCE_LIMIT = 200;

    /** Notification types the compose form offers (the client has an icon and a colour for each). */
    public const TYPES = ['info', 'alert'];

    /** Audiences the compose form offers. */
    public const TARGETS = ['all', 'operators', 'roles'];

    public function __construct(
        private NotificationService $notificationService,
        private TableExportService $tableExportService,
        private TableSummaryService $tableSummaryService,
        private ActivityLogService $activityLogService,
        private ConnectionInterface $connectionInterface,
        private Translator $translator,
        private NotificationTableQuery $notificationTableQuery,
        private PaginateNotifications $paginateNotifications,
        private CountRecipients $countRecipients,
        private NotificationCounts $notificationCounts,
        private NotificationAudience $notificationAudience,
        private RecipientOptions $recipientOptions,
        private DisplayTimezoneService $displayTimezoneService,
        private OperatorIdsWithRoles $operatorIdsWithRoles,
        private DeleteNotification $deleteNotification,
    ) {}

    /**
     * One page of the notification table. Each row carries its audience size so the client can show
     * "read / audience" without a second request.
     *
     * @param  TableFilters  $filters
     * @return LengthAwarePaginator<int, TableRow>
     */
    public function table(array $filters, int $perPage): LengthAwarePaginator
    {
        $recipients = $this->countRecipients
            ->handle();
        $query = $this->notificationTableQuery
            ->handle($filters, $recipients);
        $page = $this->paginateNotifications
            ->handle($query, $perPage);

        return $page->through(fn (Notification $notification): array => $this->tableRow($notification, $recipients));
    }

    /**
     * The summary of the same table view: the row count without search and filters (null when none
     * is active) and no column totals.
     *
     * @param  TableFilters  $filters
     * @return Summary
     */
    public function tableSummary(array $filters): array
    {
        $query = function (array $queryFilters): Builder {
            $recipients = $this->countRecipients
                ->handle();

            return $this->notificationTableQuery
                ->handle($queryFilters, $recipients);
        };

        return $this->tableSummaryService
            ->summary($query, $filters);
    }

    /**
     * Every notification the table currently matches (same search, filters and sort, no paging) as CSV or
     * XLSX, with its read progress.
     *
     * @param  TableFilters  $filters
     */
    public function export(array $filters, string $format): StreamedResponse
    {
        $recipients = $this->countRecipients
            ->handle();
        $query = $this->notificationTableQuery
            ->handle($filters, $recipients);
        $columns = [
            'messages.notifications.monitor.columns.when' => fn (Notification $notification): mixed => $notification->created_at,
            'messages.notifications.monitor.columns.type' => fn (Notification $notification): string => $notification->type,
            'messages.notifications.monitor.columns.title' => fn (Notification $notification): string => $notification->title,
            'messages.notifications.monitor.columns.target' => fn (Notification $notification): string => $notification->target === Notification::TARGET_GLOBAL
                ? $this->translate('messages.notifications.target.global')
                : ($this->operatorName($notification->operator) ?? ''),
            'messages.notifications.monitor.columns.read' => function (Notification $notification) use ($recipients): string {
                $audience = $this->audience($notification, $recipients);

                return min($this->readsCount($notification), $audience).' / '.$audience;
            },
        ];

        return $this->tableExportService
            ->download(self::SLUG, $query, $columns, $format);
    }

    /**
     * The delivery figures of the monitoring panel and the number of operators a global notification reaches.
     *
     * @return array{stats: Stats, recipients: int}
     */
    public function stats(): array
    {
        $recipients = $this->countRecipients
            ->handle();
        $counts = $this->notificationCounts
            ->handle($recipients, now()->subDay());
        $deliveries = $counts['global_total'] * $recipients;

        return [
            'stats' => [
                'total' => $counts['global_total'] + $counts['operator_total'],
                'last_24h' => $counts['since'],
                'recipients' => $recipients,
                'global_total' => $counts['global_total'],
                'global_reads' => $counts['global_reads'],
                'global_deliveries' => $deliveries,
                'global_pending' => max($deliveries - $counts['global_reads'], 0),
                'global_read_rate' => $deliveries > 0 ? round($counts['global_reads'] / $deliveries * 100, 1) : 0.0,
                'global_fully_read' => $counts['global_fully_read'],
                'operator_total' => $counts['operator_total'],
                'operator_unread' => $counts['operator_unread'],
                'operator_read' => $counts['operator_total'] - $counts['operator_unread'],
                'by_type' => $counts['by_type'],
            ],
            'recipients' => $recipients,
        ];
    }

    /**
     * One notification with its read receipts and the operators still to read it.
     *
     * @return Detail
     */
    public function detail(Notification $notification): array
    {
        $audience = $this->notificationAudience
            ->handle($notification, self::AUDIENCE_LIMIT);
        $recipients = 1;

        if ($notification->target === Notification::TARGET_GLOBAL) {
            $recipients = $this->countRecipients
                ->handle();
        }

        return [
            'notification' => $notification->toPayload() + [
                'creator' => $this->operatorName($notification->creator),
                'recipient' => $this->operatorName($notification->operator),
                'audience' => $recipients,
                'read_count' => $audience['read_count'],
            ],
            'readers' => array_map(fn (NotificationRead $read): array => [
                'id' => $read->operator_id,
                'name' => $this->operatorName($read->operator) ?? '—',
                'username' => $read->operator?->username,
                'read_at' => $this->displayTimezoneService
                    ->format($read->read_at),
            ], $audience['readers']),
            'pending' => array_map(fn (Operator $operator): array => [
                'id' => $operator->id,
                'name' => $this->operatorName($operator) ?? $operator->username,
                'username' => $operator->username,
            ], $audience['pending']),
        ];
    }

    /**
     * The choices of the compose form: operators and roles to address, and the notification types.
     *
     * @return ComposeOptions
     */
    public function composeOptions(): array
    {
        $recipientOptions = $this->recipientOptions
            ->handle();

        return [...$recipientOptions, 'types' => self::TYPES];
    }

    /**
     * Send a notification on behalf of the actor and audit it: one global row for everybody, or one row per
     * distinct recipient (operators picked by hand or holding one of the roles). Each row is broadcast as it is
     * written, so this runs outside a transaction: a rollback could not take back a push already delivered.
     * Returns how many rows were written (0 when the roles have no holders).
     *
     * @param  SendData  $data
     */
    public function send(Operator $actor, array $data): int
    {
        $builder = $this->notificationService
            ->make($data['type'], $data['title'])
            ->description($data['description'])
            ->icon($data['icon'])
            ->link($data['link'])
            ->from($actor);

        $roleHolderIds = $this->operatorIdsWithRoles
            ->handle($data['target'] === 'roles' ? $data['roles'] : []);

        $sent = match ($data['target']) {
            'operators' => array_values($builder->to($data['operators'])->all()),
            'roles' => array_values($builder->to($roleHolderIds)->all()),
            default => [$builder->toAll()],
        };

        if ($sent !== []) {
            $this->activityLogService
                ->log('created', $sent[0], null, [
                    'type' => $data['type'],
                    'title' => $data['title'],
                    'target' => $data['target'],
                    'operators' => $data['operators'],
                    'roles' => $data['roles'],
                ], ['recipients' => $data['target'] === 'all' ? null : count($sent)]);
        }

        return count($sent);
    }

    /**
     * Delete a notification with its read receipts and audit it.
     */
    public function delete(Notification $notification): void
    {
        $before = $this->snapshot($notification);

        $this->connectionInterface
            ->transaction(fn () => $this->deleteNotification
                ->handle($notification));

        $this->activityLogService
            ->log('deleted', $notification, $before);
    }

    /**
     * One row of the notification table JSON.
     *
     * @return TableRow
     */
    private function tableRow(Notification $notification, int $recipients): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'icon' => $notification->resolvedIcon(),
            'title' => $notification->title,
            'description' => $notification->description,
            'link' => $notification->link,
            'target' => $notification->target,
            'recipient' => $this->operatorName($notification->operator),
            'reads_count' => $this->readsCount($notification),
            'audience' => $this->audience($notification, $recipients),
            'created_at' => $this->displayTimezoneService
                ->format($notification->created_at),
        ];
    }

    /**
     * How many operators the notification is meant for: everybody who may sign in, or its one recipient.
     */
    private function audience(Notification $notification, int $recipients): int
    {
        return $notification->target === Notification::TARGET_GLOBAL ? $recipients : 1;
    }

    /**
     * The `reads_count` the table query selected.
     */
    private function readsCount(Notification $notification): int
    {
        $count = $notification->getAttribute('reads_count');

        return is_numeric($count) ? (int) $count : 0;
    }

    /**
     * An operator's display name: full name, else username; null without an operator.
     */
    private function operatorName(?Operator $operator): ?string
    {
        if ($operator === null) {
            return null;
        }

        return $operator->fullname ?: $operator->username;
    }

    /**
     * The audited state of a notification.
     *
     * @return array{type: string, title: string, description: string|null, link: string|null, target: string, operator_id: int|null}
     */
    private function snapshot(Notification $notification): array
    {
        return [
            'type' => $notification->type,
            'title' => $notification->title,
            'description' => $notification->description,
            'link' => $notification->link,
            'target' => $notification->target,
            'operator_id' => $notification->operator_id,
        ];
    }

    /**
     * Translate a line for the active locale, falling back to the key.
     */
    private function translate(string $key): string
    {
        $line = $this->translator
            ->get($key);

        return is_string($line) ? $line : $key;
    }
}
