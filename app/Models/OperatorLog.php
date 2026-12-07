<?php

namespace App\Models;

use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * One audit row: who did what to which record, with before/after snapshots.
 * Append-only; rows are written by the ActivityLogService.
 *
 * @property int $id
 * @property int|null $operator_id
 * @property string|null $ip
 * @property string|null $user_agent
 * @property string $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property ArrayObject<string, mixed>|null $before
 * @property ArrayObject<string, mixed>|null $after
 * @property ArrayObject<string, mixed>|null $context
 * @property CarbonImmutable|null $created_at
 */
#[Fillable([
    'operator_id',
    'ip',
    'user_agent',
    'event',
    'subject_type',
    'subject_id',
    'before',
    'after',
    'context',
    'created_at',
])]
#[WithoutTimestamps]
class OperatorLog extends Model
{
    use SerializesDates;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => AsArrayObject::class,
            'after' => AsArrayObject::class,
            'context' => AsArrayObject::class,
            'created_at' => 'datetime',
        ];
    }

    /**
     * The operator who triggered the event.
     *
     * @return BelongsTo<Operator, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    /**
     * The record the event is about.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
