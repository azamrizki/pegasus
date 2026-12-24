<?php

namespace App\Contracts;

use App\Models\Operator;
use App\Providers\BaseModuleServiceProvider;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Puts values from a record's history back (`POST /log-history/{alias}/{id}/restore`, Log module). A history
 * subject has a restorer when its registry entry names one (`restorer` in config/history.php, or the array form
 * of `$history` on {@see BaseModuleServiceProvider}); without one its history is read-only.
 *
 * The restorer saves through the module's own update path (its service), so validation, RBAC containment,
 * protected records and the audit row are the same as a save of the Edit form. The audit row it causes carries
 * `restored_from` (the history entry) in its context.
 */
interface HistoryRestorer
{
    /**
     * The attributes a restore may set back, as the audit snapshots name them (`email`, `active`).
     *
     * @return list<string>
     */
    public function fields(): array;

    /**
     * The record's present values of {@see self::fields()}, in the shape the audit snapshots hold them (no hidden
     * attributes), or null when the actor may not restore this record now: it is missing or archived, protected,
     * or outside the actor's scope.
     *
     * @return array<string, mixed>|null
     */
    public function current(Operator $actor, int $id): ?array;

    /**
     * Validate the values with the rules of the Edit form and save them through the module's service. Only the
     * given fields change; everything else keeps its present value.
     *
     * @param  array<string, mixed>  $values  field => value, every field one of {@see self::fields()}
     *
     * @throws ValidationException Keyed by field, like the Edit form.
     * @throws AuthorizationException When the actor may not edit the record.
     * @throws HttpExceptionInterface When the record is missing (404).
     */
    public function restore(Operator $actor, int $id, array $values): void;
}
