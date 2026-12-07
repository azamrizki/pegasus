<?php

namespace App\Models;

use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One preference of an operator, such as `theme` or `locale`.
 *
 * @property int $id
 * @property int $operator_id
 * @property string $key
 * @property string $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['operator_id', 'key', 'value'])]
class OperatorPreference extends Model
{
    use SerializesDates;

    /**
     * The operator the preference belongs to.
     *
     * @return BelongsTo<Operator, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
