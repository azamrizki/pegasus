<!--
@component
PermissionPicker — the searchable permission checkboxes of the module form, grouped by slug. Bound to the form field
`name` (a list of permission names); rows hidden by the search keep their checked state.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { FormField, useField } from '@/frontend/components/form';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';

    /**
     * define types
     */
    interface Props extends Pick<ElementProps, 'name' | 'label' | 'description'> {
        /** every permission name that can be picked */
        options: string[];
    }

    interface PermissionGroup {
        slug: string;
        names: string[];
    }

    /**
     * define props
     */
    let { name, label, description, options }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string[] | null>(() => name);

    /**
     * define variable
     */
    const selected = $derived(Array.isArray(field.value) ? field.value : []);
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
     * check or uncheck one permission, keeping the order of the options
     */
    function toggle(permission: string, checked: boolean) {
        const next = new Set(selected);
        if (checked) next.add(permission);
        else next.delete(permission);
        field.value = options.filter((option) => next.has(option));
        field.blur();
    }

    /**
     * whether a permission name passes the search
     */
    function visible(permission: string): boolean {
        return permission.toLowerCase().includes(query);
    }
</script>

<FormField {label} {description} error={field.error}>
    <div class="module-permission-picker" data-invalid={field.error ? '' : undefined}>
        <div class="module-permission-search">
            <Icon name="search" class="module-permission-search-icon" />
            <Input type="search" bind:value={search} onkeydown={keepFormOpen} placeholder={t('module.fields.permissionSearch')} aria-label={t('module.fields.permissionSearch')} disabled={field.disabled} />
        </div>
        <div class="module-permission-list">
            {#each groups as group (group.slug)}
                <div class="module-permission-group" hidden={!group.names.some(visible)}>
                    <span class="module-permission-slug">{group.slug}</span>
                    <div class="module-permission-items">
                        {#each group.names as permission (permission)}
                            <div class="module-permission-item" hidden={!visible(permission)}>
                                <Checkbox
                                    id="{field.id}-{permission}"
                                    value={permission}
                                    checked={selected.includes(permission)}
                                    onCheckedChange={(checked) => toggle(permission, checked === true)}
                                    disabled={field.disabled}
                                />
                                <Label for="{field.id}-{permission}">{permission.slice(group.slug.length + 1) || permission}</Label>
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
</FormField>
