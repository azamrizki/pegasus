<?php

namespace App\Models;

use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A durable notification shown in the header bell. `global` ones reach every
 * operator; `operator` ones reach only `operator_id`. Read state is kept per
 * operator in `notification_reads`.
 *
 * @property int $id
 * @property string $type
 * @property string|null $icon
 * @property string $title
 * @property string|null $description
 * @property string|null $link
 * @property string $target
 * @property int|null $operator_id
 * @property array<string, mixed>|null $data
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['type', 'icon', 'title', 'description', 'link', 'target', 'operator_id', 'data', 'created_by'])]
class Notification extends Model
{
    use SerializesDates;

    public const TARGET_GLOBAL = 'global';

    public const TARGET_OPERATOR = 'operator';

    /** Icon used when a notification sets none, by type. */
    private const DEFAULT_ICONS = [
        'alert' => 'tabler:alert-triangle',
        'info' => 'tabler:info-circle',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    /**
     * The addressed operator of a targeted notification.
     *
     * @return BelongsTo<Operator, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /**
     * The operator who sent it, when it was not sent by the system.
     *
     * @return BelongsTo<Operator, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'created_by');
    }

    /**
     * Read receipts, one per operator who opened it.
     *
     * @return HasMany<NotificationRead, $this>
     */
    public function reads(): HasMany
    {
        return $this->hasMany(NotificationRead::class);
    }

    /**
     * Notifications the operator may see: global ones and those addressed to them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, int $operatorId): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('target', self::TARGET_GLOBAL)
            ->orWhere(fn (Builder $query) => $query->where('target', self::TARGET_OPERATOR)->where('operator_id', $operatorId)));
    }

    /**
     * Notifications the operator has not read yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unreadBy(Builder $query, int $operatorId): void
    {
        $query->whereDoesntHave('reads', fn (Builder $query) => $query->where('operator_id', $operatorId));
    }

    /**
     * The icon to show: its own, or the default one for its type.
     */
    public function resolvedIcon(): string
    {
        return $this->icon ?: (self::DEFAULT_ICONS[$this->type] ?? self::DEFAULT_ICONS['info']);
    }

    /**
     * The shape the bell menu and the broadcast event send to the browser.
     *
     * @return array{id: int, type: string, icon: string, title: string, description: string|null, link: string|null, target: string, operator_id: int|null, data: array<string, mixed>|null, read: bool, created_at: string|null}
     */
    public function toPayload(bool $read = false): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'icon' => $this->resolvedIcon(),
            'title' => $this->title,
            'description' => $this->description,
            'link' => $this->link,
            'target' => $this->target,
            'operator_id' => $this->operator_id,
            'data' => $this->data,
            'read' => $read,
            'created_at' => $this->created_at === null ? null : $this->serializeDate($this->created_at),
        ];
    }
}
