/**
 * define import
 */
import type { MenuGroup, MenuItem, ModuleRow, ModulesPayload } from '@/frontend/types';

import { page, router } from '@inertiajs/svelte';
import { onMount } from 'svelte';
import { useCan } from '@/frontend/composables/useCan';

/**
 * define types
 */
export interface ModuleMenu {
    /** the visible groups, rebuilt when the payload or the operator's abilities change */
    readonly groups: MenuGroup[];
    /** true until the first payload arrives */
    readonly loading: boolean;
    /** fetch the module tree again */
    load: () => Promise<void>;
}

/**
 * sort by the `order` column
 */
function byOrder<T extends { order: number }>(a: T, b: T): number {
    return a.order - b.order;
}

/**
 * build the sidebar from the module tree (port of helios useMenu): active groups and modules only, an entry is
 * visible when its permission list is empty or any ability passes `can`; parents keep their visible children,
 * entries without a URL and without visible children are dropped, then groups left empty
 */
export function buildMenu(payload: ModulesPayload | null, can: (ability: string) => boolean): MenuGroup[] {
    if (!payload) return [];

    const allow = (permission: string[] | null) => !permission?.length || permission.some((name) => can(name));
    const visible = (row: ModuleRow) => row.active && allow(row.permission);

    const childrenOf = new Map<number, ModuleRow[]>();
    for (const row of payload.modules) {
        if (row.parent_id === null) continue;
        childrenOf.set(row.parent_id, [...(childrenOf.get(row.parent_id) ?? []), row]);
    }

    /** a module and its visible descendants, or null when nothing of it can be shown */
    const toItem = (row: ModuleRow): MenuItem | null => {
        const children = (childrenOf.get(row.id) ?? [])
            .filter(visible)
            .sort(byOrder)
            .map(toItem)
            .filter((item): item is MenuItem => item !== null);
        if (!row.url && !children.length) return null;

        return { id: row.id, label: row.label, icon: row.icon, href: row.url, external: row.external, children };
    };

    return payload.module_groups
        .filter((group) => group.active)
        .sort(byOrder)
        .map((group) => ({
            alias: group.alias,
            label: group.label,
            items: payload.modules
                .filter((row) => row.parent_id === null && row.module_groups_id === group.id && visible(row))
                .sort(byOrder)
                .map(toItem)
                .filter((item): item is MenuItem => item !== null),
        }))
        .filter((group) => group.items.length > 0);
}

/**
 * useModuleMenu — the sidebar menu from `/api/modules.json`, fetched once the layout mounts and again when the
 * signed-in operator changes. Call it during component init; on the server it stays empty (loading).
 */
export function useModuleMenu(): ModuleMenu {
    /**
     * define initialization
     */
    const can = useCan();

    /**
     * define variable
     */
    let payload = $state.raw<ModulesPayload | null>(null);
    let loading = $state(true);
    let operatorId: number | null = null;
    const groups = $derived(buildMenu(payload, can));

    /**
     * fetch the module tree; a failure keeps the last menu
     */
    async function load() {
        try {
            const response = await fetch('/api/modules.json', {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (response.ok) payload = (await response.json()) as ModulesPayload;
        } finally {
            loading = false;
        }
    }

    onMount(() => {
        operatorId = page.props.auth?.user?.id ?? null;
        void load();

        /** another operator after a visit (sign-in as, re-login): its menu differs */
        return router.on('navigate', (event) => {
            const next =
                (event.detail.page.props.auth as { user?: { id: number } | null } | undefined)?.user?.id ?? null;
            if (next === operatorId) return;
            operatorId = next;
            if (next !== null) void load();
        });
    });

    return {
        get groups() {
            return groups;
        },
        get loading() {
            return loading;
        },
        load,
    };
}
