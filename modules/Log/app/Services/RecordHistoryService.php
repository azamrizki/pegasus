<?php

namespace Modules\Log\Services;

use App\Models\Operator;
use App\Models\OperatorLog;
use App\Support\UserAgent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Log\Actions\CountRecordHistory;
use Modules\Log\Actions\RecordHistoryPage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The change history of one record: the audit rows written about it, newest first, shaped for the history
 * timeline (actor, event, changed fields, origin). A `deleted` row of a soft-deleting model is sent as `archived`,
 * since the record can still be restored. Which records have a history, and who may read it, comes
 * from the `history.subjects` registry (config/history.php).
 *
 * @phpstan-type Subject array{model: class-string<Model>, permission: string}
 * @phpstan-type Change array{field: string, before: mixed, after: mixed}
 * @phpstan-type Item array{id: int, event: string, created_at: string|null, actor: array{name: string, initials: string}|null, changes: list<Change>, ip: string|null, agent: string|null}
 * @phpstan-type Page array{items: list<Item>, next_before: int|null, total: int|null}
 */
final readonly class RecordHistoryService
{
    /** Rows per page of the timeline. */
    public const PER_PAGE = 20;

    /** Who may see where a change came from (IP and browser): the readers of the operator log. */
    public const ORIGIN_PERMISSION = 'log-operator.read';

    /** Bookkeeping attributes never shown as a change. */
    private const SKIPPED_FIELDS = ['id', 'created_at', 'updated_at', 'deleted_at', 'remember_token'];

    public function __construct(
        private ConfigRepository $configRepository,
        private Translator $translator,
        private RecordHistoryPage $recordHistoryPage,
        private CountRecordHistory $countRecordHistory,
    ) {}

    /**
     * One page of a record's history: rows older than `$before` (the newest when null), the cursor of the next
     * page (null on the last one) and, on the first page only, the total. The record itself need not exist any
     * more, so an archived or deleted record keeps its history.
     *
     * @return Page
     *
     * @throws NotFoundHttpException When the alias is not in the registry.
     * @throws AuthorizationException When the actor may not read that kind of record.
     */
    public function page(Operator $actor, string $subject, int $id, ?int $before): array
    {
        $entry = $this->subject($subject);

        if (! $actor->can($entry['permission'])) {
            throw new AuthorizationException('You may not read the history of this record.');
        }

        $subjectType = (new $entry['model'])->getMorphClass();
        $rows = $this->recordHistoryPage
            ->handle($subjectType, $id, $before, self::PER_PAGE + 1);
        $hasMore = $rows->count() > self::PER_PAGE;
        $logs = array_values($rows->take(self::PER_PAGE)->all());
        $showOrigin = $actor->can(self::ORIGIN_PERMISSION);
        $archives = in_array(SoftDeletes::class, class_uses_recursive($entry['model']), true);
        $total = null;

        if ($before === null) {
            $total = $this->countRecordHistory
                ->handle($subjectType, $id);
        }

        return [
            'items' => array_map(fn (OperatorLog $log): array => $this->item($log, $showOrigin, $archives), $logs),
            'next_before' => $hasMore && $logs !== [] ? end($logs)->id : null,
            'total' => $total,
        ];
    }

    /**
     * The registry entry of an alias.
     *
     * @return Subject
     *
     * @throws NotFoundHttpException When the alias is unknown or its entry is malformed.
     */
    private function subject(string $alias): array
    {
        $entry = $this->configRepository
            ->get("history.subjects.{$alias}");
        $model = is_array($entry) ? ($entry['model'] ?? null) : null;
        $permission = is_array($entry) ? ($entry['permission'] ?? null) : null;

        if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_string($permission) || $permission === '') {
            throw new NotFoundHttpException;
        }

        return ['model' => $model, 'permission' => $permission];
    }

    /**
     * One entry of the timeline.
     *
     * @return Item
     */
    private function item(OperatorLog $log, bool $showOrigin, bool $archives): array
    {
        return [
            'id' => $log->id,
            'event' => $archives && $log->event === 'deleted' ? 'archived' : $log->event,
            'created_at' => $log->attributesToArray()['created_at'] ?? null,
            'actor' => $this->actor($log->operator),
            'changes' => $this->changes($log->event, $log->before, $log->after),
            'ip' => $showOrigin ? $log->ip : null,
            'agent' => $showOrigin ? $this->agent($log->user_agent) : null,
        ];
    }

    /**
     * Who made the change: full name (or username) and initials; null when no operator is known ("System").
     *
     * @return array{name: string, initials: string}|null
     */
    private function actor(?Operator $operator): ?array
    {
        if ($operator === null) {
            return null;
        }

        $name = $operator->fullname ?: $operator->username;
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [$name];
        $initials = count($words) > 1
            ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1)
            : mb_substr($words[0], 0, 2);

        return ['name' => $name, 'initials' => mb_strtoupper($initials)];
    }

    /**
     * The fields the entry shows, values left raw for the page to format. An update lists the attributes its
     * `after` snapshot holds whose value moved (old → new); a creation, a restore or any other event with an
     * `after` snapshot lists its values; a deletion lists nothing.
     *
     * @param  ArrayObject<string, mixed>|null  $before
     * @param  ArrayObject<string, mixed>|null  $after
     * @return list<Change>
     */
    private function changes(string $event, ?ArrayObject $before, ?ArrayObject $after): array
    {
        if (in_array($event, ['deleted', 'force_deleted'], true)) {
            return [];
        }

        $old = $before?->getArrayCopy() ?? [];
        $new = $after?->getArrayCopy() ?? [];
        $changes = [];

        foreach ($new as $field => $value) {
            $field = (string) $field;
            $previous = $old[$field] ?? null;

            if (in_array($field, self::SKIPPED_FIELDS, true) || ($event === 'updated' && array_key_exists($field, $old) && $previous === $value)) {
                continue;
            }

            $changes[] = ['field' => $field, 'before' => $event === 'updated' ? $previous : null, 'after' => $value];
        }

        return $changes;
    }

    /**
     * The browser and system of a user agent as one short phrase: "Chrome on macOS".
     */
    private function agent(?string $userAgent): ?string
    {
        ['browser' => $browser, 'os' => $os] = UserAgent::parse($userAgent);

        if ($browser === null || $os === null) {
            return $browser ?? $os;
        }

        $pattern = $this->translator
            ->get('messages.history.agent');

        return strtr(is_string($pattern) ? $pattern : '{browser} / {os}', ['{browser}' => $browser, '{os}' => $os]);
    }
}
