<?php

namespace App\Traits;

use App\Services\ActivityLogService;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an audit row to `operator_logs` for every create, update, delete,
 * force delete and restore of the model.
 *
 * Hidden attributes and the names listed in a `$logExcept` property are left
 * out of the before/after snapshots. Dates are stored as their raw column
 * text (`Y-m-d H:i:s` in the storage timezone, `app.timezone`) on both sides,
 * never as a cast Carbon (which would JSON-encode as ISO-8601 UTC); the pages
 * that show a snapshot convert them to the display timezone.
 *
 * Model events cannot receive injected dependencies, so the trait resolves
 * {@see ActivityLogService} from the container: one of the two places outside
 * a service or controller that do so (the other is `SerializesDates`).
 *
 * @mixin Model
 */
trait LogsActivity
{
    /**
     * When true, CRUD events on this model instance produce no audit rows.
     * Toggled through {@see LogsActivity::withoutActivityLog()}.
     */
    protected bool $suppressActivityLog = false;

    /**
     * Register the model event listeners that write the audit rows.
     */
    protected static function bootLogsActivity(): void
    {
        static::created(function (Model $model): void {
            /** @var Model&self $model */
            if ($model->suppressActivityLog) {
                return;
            }

            self::activityLog()->log('created', $model, null, $model->filterLoggedAttributes($model->getAttributes()));
        });

        static::updated(function (Model $model): void {
            /** @var Model&self $model */
            $changes = $model->getChanges();

            if ($model->suppressActivityLog || $changes === [] || self::isRestoreSave($changes)) {
                return;
            }

            $original = array_intersect_key($model->loggedOriginal(), $changes);

            self::activityLog()->log(
                'updated',
                $model,
                $model->filterLoggedAttributes($original),
                $model->filterLoggedAttributes($changes),
            );
        });

        static::deleted(function (Model $model): void {
            /** @var Model&self $model */
            if ($model->suppressActivityLog) {
                return;
            }

            $event = method_exists($model, 'isForceDeleting') && $model->isForceDeleting() ? 'force_deleted' : 'deleted';

            self::activityLog()->log($event, $model, $model->filterLoggedAttributes($model->loggedOriginal()));
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model): void {
                /** @var Model&self $model */
                if ($model->suppressActivityLog) {
                    return;
                }

                self::activityLog()->log('restored', $model, null, $model->filterLoggedAttributes($model->getAttributes()));
            });
        }
    }

    /**
     * Run a block of code with audit logging disabled for this model instance.
     * Use it for bookkeeping writes already covered by a more specific audit
     * event (for example the last_login stamp written with the `login` event).
     *
     * @template TReturn
     *
     * @param  callable(static): TReturn  $callback
     * @return TReturn
     */
    public function withoutActivityLog(callable $callback): mixed
    {
        $previous = $this->suppressActivityLog;
        $this->suppressActivityLog = true;

        try {
            return $callback($this);
        } finally {
            $this->suppressActivityLog = $previous;
        }
    }

    /**
     * Remove hidden and excluded attributes before a snapshot is stored.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function filterLoggedAttributes(array $attributes): array
    {
        $except = property_exists($this, 'logExcept') ? (array) $this->logExcept : [];

        return array_diff_key($attributes, array_flip([...$this->getHidden(), ...$except]));
    }

    /**
     * The original attributes as the `before` snapshot stores them: cast values (arrays, booleans) as they are,
     * dates as their raw column text in the storage timezone, the same shape `getChanges()` gives the `after`.
     *
     * @return array<string, mixed>
     */
    public function loggedOriginal(): array
    {
        $original = $this->getOriginal();

        foreach ($original as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $original[$key] = $this->getRawOriginal($key);
            }
        }

        return $original;
    }

    /**
     * Whether an update is only the save inside `restore()` (clearing `deleted_at`, maybe stamping
     * `updated_at`): the `restored` row that follows already records it.
     *
     * @param  array<string, mixed>  $changes
     */
    private static function isRestoreSave(array $changes): bool
    {
        return array_key_exists('deleted_at', $changes)
            && $changes['deleted_at'] === null
            && array_diff(array_keys($changes), ['deleted_at', 'updated_at']) === [];
    }

    /**
     * The audit logger, resolved from the container.
     */
    private static function activityLog(): ActivityLogService
    {
        return app(ActivityLogService::class);
    }
}
