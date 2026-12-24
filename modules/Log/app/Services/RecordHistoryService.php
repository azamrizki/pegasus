<?php

namespace Modules\Log\Services;

use App\Contracts\HistoryRestorer;
use App\Models\Operator;
use App\Models\OperatorLog;
use App\Services\ActivityLogContext;
use App\Services\DisplayTimezoneService;
use App\Support\UserAgent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;
use Modules\Log\Actions\CountRecordHistory;
use Modules\Log\Actions\FindRecordHistoryEntry;
use Modules\Log\Actions\RecordHistoryPage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The change history of one record: the audit rows written about it, newest first, shaped for the history
 * timeline (actor, event, changed fields, origin). A `deleted` row of a soft-deleting model is sent as `archived`,
 * since the record can still be restored. Which records have a history, who may read it and whether values can be
 * put back from it comes from the `history.subjects` registry (config/history.php).
 *
 * A restore sets fields of an `updated` entry back to their value before it, through the subject's
 * {@see HistoryRestorer} (the module's own update path), for operators holding `<alias>.update`. The audit row
 * that save writes carries `restored_from` / `restored_from_at` in its context.
 *
 * Snapshot values of the subject's date-time attributes (its `datetime` casts) are stored in the storage
 * timezone, older rows as ISO-8601 with an offset; the timeline and `current` show them in the display
 * timezone, while a restore hands them to the restorer as `Y-m-d H:i:s` in the storage timezone.
 *
 * @phpstan-type Subject array{model: class-string<Model>, permission: string, restorer: class-string<HistoryRestorer>|null}
 * @phpstan-type Change array{field: string, before: mixed, after: mixed, restorable: bool}
 * @phpstan-type Item array{id: int, event: string, created_at: string|null, actor: array{name: string, initials: string}|null, changes: list<Change>, restorable: bool, restored_from: array{id: int, created_at: string|null}|null, ip: string|null, agent: string|null}
 * @phpstan-type Page array{items: list<Item>, next_before: int|null, total: int|null, can_restore: bool, current: array<string, mixed>|null}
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
        private Container $container,
        private ActivityLogContext $activityLogContext,
        private DisplayTimezoneService $displayTimezoneService,
        private RecordHistoryPage $recordHistoryPage,
        private CountRecordHistory $countRecordHistory,
        private FindRecordHistoryEntry $findRecordHistoryEntry,
    ) {}

    /**
     * One page of a record's history: rows older than `$before` (the newest when null), the cursor of the next
     * page (null on the last one) and, on the first page only, the total. The record itself need not exist any
     * more, so an archived or deleted record keeps its history. `can_restore` says whether the actor may put
     * values back now (the subject has a restorer, the actor holds `<alias>.update` and the restorer accepts the
     * record); then `current` holds the record's present values of the restorable fields and each restorable
     * entry and change is flagged `restorable`.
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
        $restorer = $this->restorer($entry);
        $current = $restorer !== null && $actor->can("{$subject}.update") ? $restorer->current($actor, $id) : null;
        $restorable = $restorer !== null && $current !== null ? $restorer->fields() : [];
        $datetimes = $this->displayTimezoneService
            ->datetimeAttributes($entry['model']);
        $total = null;

        if ($before === null) {
            $total = $this->countRecordHistory
                ->handle($subjectType, $id);
        }

        return [
            'items' => array_map(fn (OperatorLog $log): array => $this->item($log, $showOrigin, $archives, $restorable, $datetimes), $logs),
            'next_before' => $hasMore && $logs !== [] ? end($logs)->id : null,
            'total' => $total,
            'can_restore' => $current !== null,
            'current' => $current === null ? null : $this->displayTimezoneService
                ->displaySnapshot($current, $datetimes),
        ];
    }

    /**
     * Set fields of an `updated` entry back to their value before it, through the subject's restorer, and tag the
     * audit row of that save with the entry. Fields equal to their present value change nothing.
     *
     * @param  list<string>  $fields
     *
     * @throws NotFoundHttpException When the alias is unknown or read-only, or the entry is not an update of that record.
     * @throws AuthorizationException When the actor may not read or update that kind of record, or the restorer refuses it.
     * @throws ValidationException When a field is not restorable from that entry, or a value fails the Edit form's rules.
     */
    public function restore(Operator $actor, string $subject, int $id, int $entryId, array $fields): void
    {
        $entry = $this->subject($subject);
        $restorer = $this->restorer($entry);

        if ($restorer === null) {
            throw new NotFoundHttpException;
        }

        if (! $actor->can($entry['permission']) || ! $actor->can("{$subject}.update")) {
            throw new AuthorizationException('You may not restore this record.');
        }

        $subjectType = (new $entry['model'])->getMorphClass();
        $log = $this->findRecordHistoryEntry
            ->handle($subjectType, $id, $entryId);

        if ($log === null) {
            throw new NotFoundHttpException;
        }

        $values = [];
        $datetimes = $this->displayTimezoneService
            ->datetimeAttributes($entry['model']);

        foreach ($this->changes($log->event, $log->before, $log->after, $restorer->fields()) as $change) {
            if ($change['restorable']) {
                $values[$change['field']] = in_array($change['field'], $datetimes, true)
                    ? $this->displayTimezoneService
                        ->normalizeStored($change['before'])
                    : $change['before'];
            }
        }

        if (array_diff($fields, array_keys($values)) !== []) {
            throw ValidationException::withMessages(['fields' => $this->translate('messages.history.restore.invalid')]);
        }

        $context = ['restored_from' => $log->id, 'restored_from_at' => $log->created_at?->format(DisplayTimezoneService::FORMAT)];

        $this->activityLogContext
            ->run($context, fn () => $restorer->restore($actor, $id, array_intersect_key($values, array_flip($fields))));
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

        $restorer = is_array($entry) ? ($entry['restorer'] ?? null) : null;

        if (! is_string($model) || ! is_subclass_of($model, Model::class) || ! is_string($permission) || $permission === '') {
            throw new NotFoundHttpException;
        }

        return [
            'model' => $model,
            'permission' => $permission,
            'restorer' => is_string($restorer) && is_subclass_of($restorer, HistoryRestorer::class) ? $restorer : null,
        ];
    }

    /**
     * The restorer of a registry entry, null when its history is read-only.
     *
     * @param  Subject  $entry
     */
    private function restorer(array $entry): ?HistoryRestorer
    {
        if ($entry['restorer'] === null) {
            return null;
        }

        $restorer = $this->container
            ->make($entry['restorer']);

        return $restorer instanceof HistoryRestorer ? $restorer : null;
    }

    /**
     * One entry of the timeline.
     *
     * @param  list<string>  $restorable  The fields the actor may put back now (none when it may not restore).
     * @param  list<string>  $datetimes  The subject's date-time attributes, shown in the display timezone.
     * @return Item
     */
    private function item(OperatorLog $log, bool $showOrigin, bool $archives, array $restorable, array $datetimes): array
    {
        $changes = array_map(fn (array $change): array => $this->displayChange($change, $datetimes), $this->changes($log->event, $log->before, $log->after, $restorable));
        $restoredFrom = $log->context['restored_from'] ?? null;
        $restoredAt = $this->displayTimezoneService
            ->fromStored($log->context['restored_from_at'] ?? null);

        return [
            'id' => $log->id,
            'event' => $archives && $log->event === 'deleted' ? 'archived' : $log->event,
            'created_at' => $this->createdAt($log),
            'actor' => $this->actor($log->operator),
            'changes' => $changes,
            'restorable' => in_array(true, array_column($changes, 'restorable'), true),
            'restored_from' => is_int($restoredFrom) ? ['id' => $restoredFrom, 'created_at' => is_string($restoredAt) ? $restoredAt : null] : null,
            'ip' => $showOrigin ? $log->ip : null,
            'agent' => $showOrigin ? $this->agent($log->user_agent) : null,
        ];
    }

    /**
     * A change with its values in the display timezone when its field is a date-time attribute.
     *
     * @param  Change  $change
     * @param  list<string>  $datetimes
     * @return Change
     */
    private function displayChange(array $change, array $datetimes): array
    {
        if (! in_array($change['field'], $datetimes, true)) {
            return $change;
        }

        $change['before'] = $this->displayTimezoneService
            ->fromStored($change['before']);
        $change['after'] = $this->displayTimezoneService
            ->fromStored($change['after']);

        return $change;
    }

    /**
     * When the row was written, as the model serializes it (`Y-m-d H:i:s` in the display timezone).
     */
    private function createdAt(OperatorLog $log): ?string
    {
        $createdAt = $log->attributesToArray()['created_at'] ?? null;

        return is_string($createdAt) ? $createdAt : null;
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
     * `after` snapshot lists its values; a deletion lists nothing. A change of an update is `restorable` when its
     * field is one of `$restorable` and the `before` snapshot holds its old value.
     *
     * @param  ArrayObject<string, mixed>|null  $before
     * @param  ArrayObject<string, mixed>|null  $after
     * @param  list<string>  $restorable
     * @return list<Change>
     */
    private function changes(string $event, ?ArrayObject $before, ?ArrayObject $after, array $restorable): array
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

            $changes[] = [
                'field' => $field,
                'before' => $event === 'updated' ? $previous : null,
                'after' => $value,
                'restorable' => $event === 'updated' && array_key_exists($field, $old) && in_array($field, $restorable, true),
            ];
        }

        return $changes;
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
