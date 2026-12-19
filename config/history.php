<?php

use App\Models\Module;
use App\Models\ModuleGroup;
use App\Models\Operator;
use App\Models\Role;

/**
 * The records whose change history `GET /log-history/{subject}/{id}` serves (Log module, RecordHistoryService).
 *
 * Each key is the alias the URL carries; `model` is the Eloquent class whose morph class the audit rows store
 * in `operator_logs.subject_type`, `permission` what the viewer needs to read that history. A module adds its
 * own records here (or with `config(['history.subjects.<alias>' => [...]])` in its service provider); an alias
 * missing from this list answers 404.
 */
return [
    'subjects' => [
        'operator' => ['model' => Operator::class, 'permission' => 'operator.read'],
        'role' => ['model' => Role::class, 'permission' => 'role.read'],
        'module' => ['model' => Module::class, 'permission' => 'module.read'],
        'module-group' => ['model' => ModuleGroup::class, 'permission' => 'module-group.read'],
    ],
];
