<?php

namespace App\Models;

use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Spatie's role, bound to the project's date format and given the
 * `requires_2fa` flag. Wired in through `config/permission.php`.
 *
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property bool $requires_2fa
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Role extends SpatieRole
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory, SerializesDates;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'requires_2fa' => 'boolean',
        ];
    }
}
