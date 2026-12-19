<?php

namespace App\Contracts;

use App\Models\Operator;
use App\Providers\BaseModuleServiceProvider;
use App\Services\CommandSearchService;

/**
 * One group of records in the command palette (Ctrl/⌘ K): a module searches its own rows for the typed
 * term. A module registers its provider in its service provider (`$commandSearch` on
 * {@see BaseModuleServiceProvider}), which tags it with {@see self::TAG};
 * {@see CommandSearchService} runs the providers whose permission the operator holds.
 *
 * @phpstan-type CommandItem array{id: int|string, title: string, subtitle: string|null, url: string, initials?: string, icon?: string, badge?: array{label: string, tone: string}}
 */
interface CommandSearchProvider
{
    /** Container tag of every provider. */
    public const TAG = 'command.search';

    /**
     * The group's key, the module slug (`operator`).
     */
    public function key(): string;

    /**
     * The group's heading in the active locale (`Operators`).
     */
    public function label(): string;

    /**
     * The permission an operator needs for the group to run (`operator.read`).
     */
    public function permission(): string;

    /**
     * Up to `$limit` rows matching the term, already shaped for the palette. `badge.tone` is a StatusBadge tone
     * (success, warning, destructive, info, accent, neutral).
     *
     * @return list<CommandItem>
     */
    public function search(Operator $actor, string $term, int $limit): array;
}
