<?php

namespace App\Models;

use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Spatie's permission, bound to the project's date format. Wired in through
 * `config/permission.php`.
 *
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Permission extends SpatiePermission
{
    use SerializesDates;
}
