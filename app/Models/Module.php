<?php

namespace App\Models;

use App\Traits\LogsActivity;
use App\Traits\SerializesDates;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A sidebar menu entry. Its `permission` list decides who sees it; the
 * `<alias>.<action>` names are what the module's routes are gated by.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property int|null $module_groups_id
 * @property ArrayObject<int, string>|null $permission
 * @property string $name
 * @property string|null $alias
 * @property string $label
 * @property string|null $icon
 * @property string|null $url
 * @property string|null $route_name
 * @property bool $badge
 * @property string|null $badge_source
 * @property bool $active
 * @property bool $external
 * @property int $order
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 */
#[Fillable([
    'parent_id',
    'module_groups_id',
    'permission',
    'name',
    'alias',
    'label',
    'icon',
    'url',
    'route_name',
    'badge',
    'badge_source',
    'active',
    'external',
    'order',
])]
class Module extends Model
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
            'permission' => AsArrayObject::class,
            'badge' => 'boolean',
            'active' => 'boolean',
            'external' => 'boolean',
            'order' => 'integer',
        ];
    }

    /**
     * The menu group the module sits in.
     *
     * @return BelongsTo<ModuleGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(ModuleGroup::class, 'module_groups_id');
    }

    /**
     * The parent menu of a sub-menu.
     *
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * Sub-menus, in menu order.
     *
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order');
    }
}
