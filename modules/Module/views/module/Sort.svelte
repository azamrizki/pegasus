<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';

    import { router } from '@inertiajs/svelte';
    import { on } from 'svelte/events';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { toIconName } from '@/frontend/utils/icon';

    import ModuleController from '@/frontend/actions/Modules/Module/Http/Controllers/ModuleController';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    type Scope = 'group' | 'module' | 'child';

    interface SortItem {
        id: number;
        label: string;
        icon: string | null;
    }

    interface SortModule extends SortItem {
        children: SortItem[];
    }

    interface SortGroup {
        id: number;
        label: string;
        modules: SortModule[];
    }

    interface Props {
        groups: SortGroup[];
    }

    /** one item of one level: the groups (container null), a group's modules, or a module's children */
    interface Slot {
        scope: Scope;
        containerId: number | null;
        index: number;
    }

    /**
     * define props
     */
    let { groups }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     *
     * `tree` follows the `groups` prop and is overwritten on every move, so the new order shows at once; the
     * reorder request reloads the prop with the saved order, which replaces the optimistic one.
     */
    let tree = $derived<SortGroup[]>(groups);
    let saving = $state(false);
    let dragged = $state<Slot | null>(null);
    let target = $state<(Slot & { position: 'before' | 'after' }) | null>(null);

    /**
     * move one item to another index of the same level, then save that level's order
     */
    function move(scope: Scope, containerId: number | null, from: number, to: number) {
        if (from === to || to < 0 || to >= siblings(scope, containerId).length) return;

        if (scope === 'group') {
            tree = arrayMove(tree, from, to);
        } else if (scope === 'module') {
            tree = tree.map((group) => (group.id === containerId ? { ...group, modules: arrayMove(group.modules, from, to) } : group));
        } else {
            tree = tree.map((group) => ({
                ...group,
                modules: group.modules.map((module) => (module.id === containerId ? { ...module, children: arrayMove(module.children, from, to) } : module)),
            }));
        }

        save(scope, containerId);
    }

    /**
     * send the order of one level; a refused order (stale page) reloads the saved tree and says why
     */
    function save(scope: Scope, containerId: number | null) {
        router.patch(
            ModuleController.reorder.url(),
            { scope, container_id: containerId, ordered_ids: siblings(scope, containerId).map((item) => item.id) },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => (saving = true),
                onFinish: () => (saving = false),
                onError: (errors) => toast.error(Object.values(errors)[0] ?? t('module.validation.reorderScope')),
            },
        );
    }

    /**
     * the items of one level, in their current order
     */
    function siblings(scope: Scope, containerId: number | null): { id: number }[] {
        if (scope === 'group') return tree;
        if (scope === 'module') return tree.find((group) => group.id === containerId)?.modules ?? [];
        for (const group of tree) {
            const parent = group.modules.find((module) => module.id === containerId);
            if (parent) return parent.children;
        }
        return [];
    }

    /**
     * a copy of the list with one item moved from one index to another
     */
    function arrayMove<T>(list: T[], from: number, to: number): T[] {
        const next = [...list];
        const [item] = next.splice(from, 1);
        next.splice(to, 0, item);
        return next;
    }

    /**
     * whether the dragged item belongs to this level: items never leave their own group or parent
     */
    function accepts(scope: Scope, containerId: number | null): boolean {
        return dragged !== null && dragged.scope === scope && dragged.containerId === containerId;
    }

    /**
     * the drop marker of an item, shown above or below it while a sibling is dragged over
     */
    function dropMarker(scope: Scope, containerId: number | null, index: number): 'before' | 'after' | undefined {
        if (!target || target.scope !== scope || target.containerId !== containerId || target.index !== index) return undefined;
        return target.position;
    }

    /**
     * whether this item is the one being dragged
     */
    function isDragged(scope: Scope, containerId: number | null, index: number): boolean {
        return dragged?.scope === scope && dragged.containerId === containerId && dragged.index === index;
    }

    /**
     * forget the drag once it ends, dropped or not
     */
    function endDrag() {
        dragged = null;
        target = null;
    }

    /**
     * make a grip start dragging its row (native HTML5 drag and drop, the whole row as the drag image)
     */
    function dragHandle(scope: Scope, containerId: number | null, index: number): Attachment<HTMLElement> {
        return (node) => {
            const stopStart = on(node, 'dragstart', (event: DragEvent) => {
                if (saving) {
                    event.preventDefault();
                    return;
                }
                dragged = { scope, containerId, index };
                const row = node.closest('li');
                if (event.dataTransfer) {
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', String(index));
                    if (row) event.dataTransfer.setDragImage(row, 16, 16);
                }
            });
            const stopEnd = on(node, 'dragend', endDrag);

            return () => {
                stopStart();
                stopEnd();
            };
        };
    }

    /**
     * make a row accept its dragged siblings: the upper half drops before it, the lower half after it; drags of
     * another level pass through to the enclosing row
     */
    function dropZone(scope: Scope, containerId: number | null, index: number): Attachment<HTMLElement> {
        return (node) => {
            const stopOver = on(node, 'dragover', (event: DragEvent) => {
                if (!accepts(scope, containerId)) return;
                event.preventDefault();
                event.stopPropagation();
                if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
                const rect = node.getBoundingClientRect();
                target = { scope, containerId, index, position: event.clientY < rect.top + rect.height / 2 ? 'before' : 'after' };
            });
            const stopDrop = on(node, 'drop', (event: DragEvent) => {
                if (!accepts(scope, containerId) || !dragged) return;
                event.preventDefault();
                event.stopPropagation();
                const from = dragged.index;
                let to = dropMarker(scope, containerId, index) === 'before' ? index : index + 1;
                if (from < to) to -= 1;
                endDrag();
                move(scope, containerId, from, to);
            });

            return () => {
                stopOver();
                stopDrop();
            };
        };
    }
</script>

{#snippet grip(scope: Scope, containerId: number | null, index: number, label: string)}
    <span class="module-sort-handle" draggable={saving ? 'false' : 'true'} title={t('module.sort.dragHandle', { label })} aria-hidden="true" {@attach dragHandle(scope, containerId, index)}>
        <Icon name="grip-vertical" />
    </span>
{/snippet}

{#snippet arrows(scope: Scope, containerId: number | null, index: number, count: number, label: string)}
    <div class="module-sort-arrows">
        <Button size="icon-xs" variant="ghost" aria-label={t('module.sort.moveUp', { label })} disabled={saving || index === 0} onclick={() => move(scope, containerId, index, index - 1)}>
            <Icon name="arrow-up" />
        </Button>
        <Button size="icon-xs" variant="ghost" aria-label={t('module.sort.moveDown', { label })} disabled={saving || index === count - 1} onclick={() => move(scope, containerId, index, index + 1)}>
            <Icon name="arrow-down" />
        </Button>
    </div>
{/snippet}

<svelte:head>
    <title>{t('module.sort.title')}</title>
</svelte:head>

<div class="crud-page module-page">
    <Card class="crud-card">
        <CardHeader>
            <CardTitle class="module-card-title"><Icon name="tabler:arrows-sort" />{t('module.sort.heading')}</CardTitle>
            <CardDescription>{t('module.sort.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            {#if tree.length === 0}
                <p class="module-sort-empty">{t('module.sort.empty')}</p>
            {:else}
                <ol class="module-sort-groups" aria-busy={saving}>
                    {#each tree as group, groupIndex (group.id)}
                        <li
                            class="module-sort-group"
                            data-dragging={isDragged('group', null, groupIndex) || undefined}
                            data-drop={dropMarker('group', null, groupIndex)}
                            {@attach dropZone('group', null, groupIndex)}
                        >
                            <div class="module-sort-row module-sort-group-header">
                                {@render grip('group', null, groupIndex, group.label)}
                                <span class="module-sort-group-label">{group.label}</span>
                                <span class="module-sort-count">{t('module.sort.moduleCount', { count: group.modules.length })}</span>
                                {@render arrows('group', null, groupIndex, tree.length, group.label)}
                            </div>

                            {#if group.modules.length}
                                <ol class="module-sort-modules">
                                    {#each group.modules as module, moduleIndex (module.id)}
                                        <li
                                            class="module-sort-module"
                                            data-dragging={isDragged('module', group.id, moduleIndex) || undefined}
                                            data-drop={dropMarker('module', group.id, moduleIndex)}
                                            {@attach dropZone('module', group.id, moduleIndex)}
                                        >
                                            <div class="module-sort-row">
                                                {@render grip('module', group.id, moduleIndex, module.label)}
                                                <Icon name={toIconName(module.icon)} class="module-sort-icon" />
                                                <span class="module-sort-label">{module.label}</span>
                                                {@render arrows('module', group.id, moduleIndex, group.modules.length, module.label)}
                                            </div>

                                            {#if module.children.length}
                                                <ol class="module-sort-children">
                                                    {#each module.children as child, childIndex (child.id)}
                                                        <li
                                                            class="module-sort-child"
                                                            data-dragging={isDragged('child', module.id, childIndex) || undefined}
                                                            data-drop={dropMarker('child', module.id, childIndex)}
                                                            {@attach dropZone('child', module.id, childIndex)}
                                                        >
                                                            <div class="module-sort-row">
                                                                {@render grip('child', module.id, childIndex, child.label)}
                                                                <Icon name={toIconName(child.icon)} class="module-sort-icon" />
                                                                <span class="module-sort-label">{child.label}</span>
                                                                {@render arrows('child', module.id, childIndex, module.children.length, child.label)}
                                                            </div>
                                                        </li>
                                                    {/each}
                                                </ol>
                                            {/if}
                                        </li>
                                    {/each}
                                </ol>
                            {/if}
                        </li>
                    {/each}
                </ol>
            {/if}
        </CardContent>
    </Card>
</div>
