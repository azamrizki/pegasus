<?php

namespace App\Models;

use App\Traits\LogsActivity;
use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A heading of the sidebar menu that groups modules.
 *
 * @property int $id
 * @property string $alias
 * @property string $label
 * @property int $order
 * @property bool $active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable(['alias', 'label', 'order', 'active'])]
class ModuleGroup extends Model
{
    use LogsActivity, SerializesDates, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'order' => 'integer',
        ];
    }

    /**
     * Top-level modules of the group; sub-menus hang off their parent module.
     *
     * @return HasMany<Module, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'module_groups_id')->whereNull('parent_id');
    }
}
