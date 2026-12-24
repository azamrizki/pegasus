<?php

namespace App\Traits;

use App\Services\DisplayTimezoneService;
use DateTimeInterface;

/**
 * Mix-in that forces every date/datetime attribute to serialize as a plain
 * `Y-m-d H:i:s` string (no ISO-8601, no timezone suffix) in the display
 * timezone when the model is cast to array/JSON — i.e. everything Inertia
 * sends to the frontend.
 *
 * Values are stored in `app.timezone`; the string is converted to the display
 * timezone of the signed-in operator first (their preference, else the Web
 * Config default, else `app.timezone`). Models cannot receive injected
 * dependencies, so the trait resolves {@see DisplayTimezoneService} from the
 * container, like `LogsActivity` does for its logger.
 *
 * The frontend shows the returned string verbatim; it must NOT re-parse or
 * reformat these values. Any datetime column must be `datetime`-cast so it
 * routes through here (timestamps + deleted_at are auto-cast by Eloquent).
 * A date-only column takes a `date:Y-m-d` cast: Eloquent formats a cast with
 * its own format without this method, so a day never moves to another one.
 *
 * Usage:
 *     class Operator extends Model {
 *         use SerializesDates;
 *     }
 */
trait SerializesDates
{
    /**
     * Format a date for array/JSON serialization, in the display timezone.
     */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return app(DisplayTimezoneService::class)->format($date);
    }
}
