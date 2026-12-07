<?php

namespace App\Actions\Notification;

use App\Models\Notification;

/**
 * Inserts rows into the `notifications` table.
 */
final class CreateNotification
{
    /**
     * Insert one notification row.
     *
     * @param  array{type: string, icon: string|null, title: string, description: string|null, link: string|null, target: string, operator_id: int|null, data: array<string, mixed>|null, created_by: int|null}  $attributes
     */
    public function handle(array $attributes): Notification
    {
        return Notification::query()->create($attributes);
    }
}
