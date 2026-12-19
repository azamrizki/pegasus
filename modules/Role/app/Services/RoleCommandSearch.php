<?php

namespace Modules\Role\Services;

use App\Contracts\CommandSearchProvider;
use App\Models\Operator;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Contracts\Translation\Translator;
use Modules\Role\Actions\SearchRoles;

/**
 * The "Roles" group of the command palette: the role name and "N permissions · M operators". The row opens
 * the edit form for an operator holding `role.update` (never for the superadmin role, which nobody edits),
 * else the role list searched for the name.
 */
final readonly class RoleCommandSearch implements CommandSearchProvider
{
    public function __construct(
        private SearchRoles $searchRoles,
        private Translator $translator,
    ) {}

    /**
     * The group's key: the module slug.
     */
    public function key(): string
    {
        return 'role';
    }

    /**
     * The group's heading.
     */
    public function label(): string
    {
        $text = $this->translator
            ->get('messages.role.title');

        return is_string($text) ? $text : 'messages.role.title';
    }

    /**
     * Listing roles needs `role.read`.
     */
    public function permission(): string
    {
        return 'role.read';
    }

    /**
     * The matching roles, shaped for the palette.
     *
     * {@inheritDoc}
     */
    public function search(Operator $actor, string $term, int $limit): array
    {
        $roles = $this->searchRoles
            ->handle($term, $limit);
        $canEdit = $actor->can('role.update');

        return array_values($roles->map(fn (Role $role): array => [
            'id' => $role->id,
            'title' => $role->name,
            'subtitle' => $this->count('messages.command.permissions', (int) $role->getAttribute('permissions_count'))
                .' · '.$this->count('messages.command.operators', (int) $role->getAttribute('operators_count')),
            'url' => $canEdit && $role->name !== RbacService::SUPERADMIN
                ? route('role.edit', $role, false)
                : route('role.index', ['search' => $role->name], false),
            'icon' => 'tabler:shield-lock',
        ])->all());
    }

    /**
     * A counted phrase (`12 permissions`) in the active locale.
     */
    private function count(string $key, int $count): string
    {
        $text = $this->translator
            ->choice($key, $count);

        return trim(str_replace('{count}', (string) $count, $text));
    }
}
