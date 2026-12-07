<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Bookkeeping once a sign-in has fully completed (password, and the 2FA code when enrolled).
 */
final class RecordCompletedLogin
{
    /**
     * Reset the attempt counter, stamp `last_login` and mark the operator online. The `login` event
     * already records the sign-in, so the redundant `updated` audit row is suppressed.
     */
    public function handle(Operator $operator): void
    {
        $operator->withoutActivityLog(function (Operator $operator): void {
            $operator->forceFill([
                'login_attempt' => 0,
                'last_login' => now(),
                'status' => 'online',
            ])->save();
        });
    }
}
