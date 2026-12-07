<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';

    /**
     * define types
     */
    interface Props {
        /** every permission name that can be picked */
        options: string[];
        /** the names checked when the form opens */
        selected?: string[];
        /** the form field, submitted once per checked name */
        name?: string;
        disabled?: boolean;
        invalid?: boolean;
    }

    interface PermissionGroup {
        slug: string;
        names: string[];
    }

    /**
     * define props
     */
    let { options, selected = [], name = 'permission[]', disabled = false, invalid = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Rows that do not match the search are hidden, not removed, so their checkboxes still submit.
     */
    const id = $props.id();
    let search = $state('');
    const query = $derived(search.trim().toLowerCase());
    const groups = $derived(groupBySlug(options));
    const matches = $derived(options.filter((option) => option.toLowerCase().includes(query)).length);

    /**
     * group `operator.read`, `operator.update`, ... under their `operator` slug, in the given order
     */
    function groupBySlug(names: string[]): PermissionGroup[] {
        const bySlug = new Map<string, string[]>();
        for (const permission of names) {
            const slug = permission.includes('.') ? permission.slice(0, permission.lastIndexOf('.')) : permission;
            bySlug.set(slug, [...(bySlug.get(slug) ?? []), permission]);
        }
        return [...bySlug].map(([slug, members]) => ({ slug, names: members }));
    }

    /**
     * Enter in the search box filters only: it must not submit the surrounding form
     */
    function keepFormOpen(event: KeyboardEvent) {
        if (event.key === 'Enter') event.preventDefault();
    }

    /**
     * whether a permission name passes the search
     */
    function visible(permission: string): boolean {
        return permission.toLowerCase().includes(query);
    }
</script>

<div class="module-permission-picker" data-invalid={invalid || undefined}>
    <div class="module-permission-search">
        <Icon name="search" class="module-permission-search-icon" />
        <Input type="search" bind:value={search} onkeydown={keepFormOpen} placeholder={t('module.fields.permissionSearch')} aria-label={t('module.fields.permissionSearch')} {disabled} />
    </div>
    <div class="module-permission-list">
        {#each groups as group (group.slug)}
            <div class="module-permission-group" hidden={!group.names.some(visible)}>
                <span class="module-permission-slug">{group.slug}</span>
                <div class="module-permission-items">
                    {#each group.names as permission (permission)}
                        <div class="module-permission-item" hidden={!visible(permission)}>
                            <Checkbox id="{id}-{permission}" {name} value={permission} defaultChecked={selected.includes(permission)} {disabled} />
                            <Label for="{id}-{permission}">{permission.slice(group.slug.length + 1) || permission}</Label>
                        </div>
                    {/each}
                </div>
            </div>
        {/each}
        {#if matches === 0}
            <p class="module-permission-empty">{t('module.fields.permissionEmpty')}</p>
        {/if}
    </div>
</div>
