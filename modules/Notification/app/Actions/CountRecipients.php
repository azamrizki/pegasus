<?php

namespace Modules\Notification\Actions;

use App\Models\Operator;

/**
 * Counts the operators a global notification is expected to reach.
 */
final class CountRecipients
{
    /**
     * Operators who may sign in (active, not blocked, not archived).
     */
    public function handle(): int
    {
        return Operator::query()->active()->count();
    }
}
