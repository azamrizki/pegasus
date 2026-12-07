<?php

namespace App\Actions\ActivityLog;

use App\Models\OperatorLog;

/**
 * Inserts rows into the `operator_logs` audit trail.
 */
final class CreateActivityLog
{
    /**
     * Insert one audit row.
     *
     * @param  array{operator_id: int, ip: string|null, user_agent: string|null, event: string, subject_type: string|null, subject_id: int|string|null, before: array<string, mixed>|null, after: array<string, mixed>|null, context: array<string, mixed>|null}  $attributes
     */
    public function handle(array $attributes): OperatorLog
    {
        return OperatorLog::query()->create([...$attributes, 'created_at' => now()]);
    }
}
