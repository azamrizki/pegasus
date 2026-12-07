<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Counts one sign-in attempt and blocks the account once the count passes the limit.
 */
final class CountLoginAttempt
{
    /**
     * Increment `login_attempt`; past {@see Operator::MAX_LOGIN_ATTEMPTS} the operator is blocked.
     *
     * @return bool Whether the attempt went over the limit and the account is now blocked.
     */
    public function handle(Operator $operator): bool
    {
        $operator->increment('login_attempt');

        if ($operator->login_attempt <= Operator::MAX_LOGIN_ATTEMPTS) {
            return false;
        }

        $operator->forceFill([
            'blocked' => true,
            'blocked_reason' => 'Login attempt exceeded',
        ])->save();

        return true;
    }
}
