<?php

namespace App\Traits;

use DateTimeInterface;

/**
 * Mix-in that forces every date/datetime attribute to serialize as a plain
 * `Y-m-d H:i:s` string (no ISO-8601, no timezone suffix) when the model is
 * cast to array/JSON — i.e. everything Inertia sends to the frontend.
 *
 * The frontend shows the returned string verbatim; it must NOT re-parse or
 * reformat these values. Any datetime column must be `datetime`-cast so it
 * routes through here (timestamps + deleted_at are auto-cast by Eloquent).
 *
 * Usage:
 *     class Operator extends Model {
 *         use SerializesDates;
 *     }
 */
trait SerializesDates
{
    /**
     * Format a date for array/JSON serialization.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
