<?php

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Models\Role;
use Modules\Module\Services\ModuleGroupHistoryRestorer;
use Modules\Module\Services\ModuleHistoryRestorer;
use Modules\Operator\Services\OperatorHistoryRestorer;
use Modules\Role\Services\RoleHistoryRestorer;

/**
 * The records whose change history `GET /log-history/{subject}/{id}` serves (Log module, RecordHistoryService).
 *
 * Each key is the alias the URL carries; `model` is the Eloquent class whose morph class the audit rows store
 * in `operator_logs.subject_type`, `permission` what the viewer needs to read that history. The optional
 * `restorer` (an App\Contracts\HistoryRestorer) lets operators holding `<alias>.update` put values of an
 * `updated` entry back; without it the history is read-only. A module adds its own records with `$history` in
 * its service provider (App\Providers\BaseModuleServiceProvider); an alias missing from this list answers 404.
 */
return [
    'subjects' => [
        'operator' => ['model' => Operator::class, 'permission' => 'operator.read', 'restorer' => OperatorHistoryRestorer::class],
        'role' => ['model' => Role::class, 'permission' => 'role.read', 'restorer' => RoleHistoryRestorer::class],
        'module' => ['model' => Module::class, 'permission' => 'module.read', 'restorer' => ModuleHistoryRestorer::class],
        'module-group' => ['model' => ModuleGroup::class, 'permission' => 'module-group.read', 'restorer' => ModuleGroupHistoryRestorer::class],
    ],

    /**
     * Days `operator_logs` rows are kept before the daily `model:prune` deletes them (App\Models\OperatorLog).
     * `auth_days`: sign-ins, sign-outs and failed sign-ins. `record_days`: everything else, the record histories
     * included. Empty keeps the rows forever; raise or set them as the app grows.
     */
    'retention' => [
        'auth_days' => env('AUDIT_AUTH_RETENTION_DAYS', 90),
        'record_days' => env('AUDIT_RECORD_RETENTION_DAYS'),
    ],
];
