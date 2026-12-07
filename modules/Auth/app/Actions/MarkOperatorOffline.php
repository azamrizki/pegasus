<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;

/**
 * Marks an operator offline when they sign out.
 */
final class MarkOperatorOffline
{
    /**
     * Set `status` to offline. The `logout` event records the sign-out, so no `updated` audit row is written.
     */
    public function handle(Operator $operator): void
    {
        $operator->withoutActivityLog(function (Operator $operator): void {
            $operator->forceFill(['status' => 'offline'])->save();
        });
    }
}
