<?php

use App\Models\Operator;
use Illuminate\Support\Facades\Broadcast;

/** Global notifications: every authenticated operator receives them. */
Broadcast::channel('notifications', fn (Operator $operator): bool => true);

/** Targeted notifications: only the addressed operator may subscribe. */
Broadcast::channel('notifications.operator.{id}', fn (Operator $operator, int $id): bool => $operator->id === $id);
