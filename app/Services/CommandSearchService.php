<?php

namespace App\Services;

use App\Contracts\CommandSearchProvider;
use App\Models\Operator;
use ArrayObject;
use Illuminate\Container\Attributes\Tag;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * The server side of the command palette (Ctrl/⌘ K): record search through the providers the modules
 * register (one group each, run only for an operator holding the provider's permission) and the "Add …"
 * actions of the menu modules the operator may create in. Pages, theme, lock and settings live in the
 * frontend: the menu tree already reaches it through `/api/modules.json`.
 *
 * @phpstan-import-type CommandItem from CommandSearchProvider
 *
 * @phpstan-type CommandGroup array{key: string, label: string, items: list<CommandItem>}
 * @phpstan-type CommandAction array{label: string, url: string, icon: string}
 */
final readonly class CommandSearchService
{
    /** Shortest term that reaches the providers. */
    public const MIN_LENGTH = 2;

    /** Rows per group. */
    public const LIMIT = 5;

    /**
     * @param  iterable<CommandSearchProvider>  $providers
     */
    public function __construct(
        #[Tag(CommandSearchProvider::TAG)]
        private iterable $providers,
        private MenuService $menuService,
        private Router $router,
        private Translator $translator,
    ) {}

    /**
     * The record groups matching the term, in provider registration order; empty groups are left out, and a
     * term shorter than {@see self::MIN_LENGTH} searches nothing.
     *
     * @return array{groups: list<CommandGroup>}
     */
    public function search(Operator $actor, string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < self::MIN_LENGTH) {
            return ['groups' => []];
        }

        $groups = [];

        foreach ($this->providers as $provider) {
            if (! $actor->can($provider->permission())) {
                continue;
            }

            $items = $provider->search($actor, $term, self::LIMIT);

            if ($items !== []) {
                $groups[] = ['key' => $provider->key(), 'label' => $provider->label(), 'items' => $items];
            }
        }

        return ['groups' => $groups];
    }

    /**
     * "Add …" for every active, internal menu module the operator sees whose slug has a `<slug>.create`
     * route and permission the operator holds, in menu order. The label is the module's own create title
     * (`messages.<section>.createTitle` or `addTitle`), else `messages.command.add` with the menu label.
     *
     * @return list<CommandAction>
     */
    public function actions(Operator $actor): array
    {
        $tree = $this->menuService
            ->tree();
        $actions = [];

        foreach ($tree['modules'] as $module) {
            $permissions = $this->permissions($module['permission'] ?? null);

            if (($module['active'] ?? false) !== true || ($module['external'] ?? false) === true || $permissions === []) {
                continue;
            }

            $slug = Str::beforeLast($permissions[0], '.');
            $create = "{$slug}.create";
            $hasRoute = $this->router
                ->has($create);
            $sees = array_filter($permissions, fn (string $permission): bool => $actor->can($permission)) !== [];

            if (isset($actions[$slug]) || ! $hasRoute || ! $sees || ! $actor->can($create)) {
                continue;
            }

            $label = is_string($module['label'] ?? null) ? $module['label'] : $slug;
            $icon = $module['icon'] ?? null;
            $actions[$slug] = [
                'label' => $this->addLabel($label),
                'url' => route($create, [], false),
                'icon' => is_string($icon) && $icon !== '' ? $icon : 'plus',
            ];
        }

        return array_values($actions);
    }

    /**
     * The permission names of a menu row (a list, or the ArrayObject of a fresh model).
     *
     * @return list<string>
     */
    private function permissions(mixed $permission): array
    {
        $names = $permission instanceof ArrayObject ? $permission->getArrayCopy() : $permission;

        return is_array($names) ? array_values(array_filter($names, fn (mixed $name): bool => is_string($name) && $name !== '')) : [];
    }

    /**
     * The label of a module's "Add …" action.
     */
    private function addLabel(string $menuLabel): string
    {
        $label = $this->translator
            ->get('messages.command.add');

        return is_string($label) ? strtr($label, ['{name}' => $menuLabel]) : $menuLabel;
    }
}
