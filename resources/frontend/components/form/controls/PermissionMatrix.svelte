<!--
@component
PermissionMatrix — a checkbox grid for permissions named `resource.action` (`operator.read`): rows are resources,
columns are actions, with row, column and "all" toggles that show an indeterminate state when partly ticked.
Pass `modules` (RbacService::menuRows()) to unlock a second view listing the sidebar instead of raw resources;
both views edit the same selection, so switching never loses a tick.

The selection is submitted by one hidden `<input name="{name}[]">` per value, so it works inside an Inertia `<Form>`.
Nothing is sent when nothing is ticked: backends treat a missing field as an empty list.

```svelte
<PermissionMatrix name="permissions" label={t('role.fields.permissions')} items={permissionItems} {modules} bind:value={selected} disabled={processing} error={errors.permissions} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { CheckedState } from '@/frontend/components/form/controls/checkbox';
    import type { ModuleOption, PermissionItem, PermissionMatrixMode } from '@/frontend/types/components/form';

    import { Checkbox } from '@/frontend/components/form/controls/checkbox';
    import { FieldError } from '@/frontend/components/form/controls/field';
    import { Tabs, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';
    import { useI18n } from '@/frontend/composables/useI18n';

    /**
     * define types
     */
    interface Props {
        name: string;
        items: PermissionItem[];
        modules?: ModuleOption[];
        value?: string[];
        label?: string;
        disabled?: boolean;
        error?: string;
        class?: string;
    }

    /** one permission split into its resource and action */
    interface Parsed {
        value: string;
        resource: string;
        action: string;
    }

    /** a rendered row: a resource, a menu entry, or a header owning the rows below it */
    interface MatrixRow {
        key: string;
        resource: string;
        label: string;
        depth: number;
        header: boolean;
        values: string[];
    }

    /**
     * define props
     */
    let { name, items, modules = [], value = $bindable([]), label, disabled = false, error, class: className }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Each item is split on its LAST dot: slugs are kebab-case and the dot only separates the action
     * (`log-operator.delete`), and a hand-made dotted name still yields one action column instead of several.
     */
    const id = $props.id();
    let mode = $state<PermissionMatrixMode>('module');
    const view = $derived<PermissionMatrixMode>(modules.length > 0 ? mode : 'permission');
    const parsed = $derived<Parsed[]>(items.map((item) => split(item.value)));
    const selected = $derived(new Set(value));
    const resources = $derived(unique(parsed.map((item) => item.resource)));
    const actions = $derived(unique(parsed.map((item) => item.action).filter((action) => action !== '')));
    const allValues = $derived(parsed.map((item) => item.value));
    const cells = $derived(new Map(parsed.map((item) => [cellKey(item.resource, item.action), item.value])));
    const resourceRows = $derived<MatrixRow[]>(resources.map((resource) => leafRow(resource, resource, 0)));
    const moduleRows = $derived<MatrixRow[]>(buildModuleRows(modules));
    const rows = $derived(view === 'module' ? moduleRows : resourceRows);

    /**
     * split a permission name into resource and action
     */
    function split(raw: string): Parsed {
        const dot = raw.lastIndexOf('.');
        if (dot === -1) return { value: raw, resource: raw, action: '' };
        return { value: raw, resource: raw.slice(0, dot), action: raw.slice(dot + 1) };
    }

    /**
     * drop duplicates, keeping the first occurrence's order
     */
    function unique(list: string[]): string[] {
        return [...new Set(list)];
    }

    /**
     * the lookup key of one (resource, action) cell
     */
    function cellKey(resource: string, action: string): string {
        return `${resource}\u0000${action}`;
    }

    /**
     * the permission values of one resource
     */
    function rowValues(resource: string): string[] {
        return parsed.filter((item) => item.resource === resource).map((item) => item.value);
    }

    /**
     * the permission values of one action column
     */
    function columnValues(action: string): string[] {
        return parsed.filter((item) => item.action === action).map((item) => item.value);
    }

    /**
     * a checkbox row for one resource
     */
    function leafRow(resource: string, rowLabel: string, depth: number): MatrixRow {
        return { key: `row:${resource}`, resource, label: rowLabel, depth, header: false, values: rowValues(resource) };
    }

    /**
     * Rows of the "by module" view, in sidebar order. A container (no slug) becomes a header owning every
     * permission below it until the depth returns to its own level. Resources no menu entry claims land in a
     * trailing "other" group: leaving them out would strip them silently the next time the form is saved.
     */
    function buildModuleRows(source: ModuleOption[]): MatrixRow[] {
        const built: MatrixRow[] = [];
        const claimed = new Set<string>();

        source.forEach((module, index) => {
            if (module.slug) {
                if (claimed.has(module.slug)) return;
                claimed.add(module.slug);
                const row = leafRow(module.slug, module.label, module.depth);
                if (row.values.length > 0) built.push(row);
                return;
            }

            const owned: string[] = [];
            for (let next = index + 1; next < source.length && source[next].depth > module.depth; next++) {
                const slug = source[next].slug;
                if (slug) owned.push(...rowValues(slug));
            }

            if (owned.length > 0) {
                built.push({ key: `header:${index}`, resource: '', label: module.label, depth: module.depth, header: true, values: unique(owned) });
            }
        });

        const orphans = resources.filter((resource) => !claimed.has(resource));

        if (orphans.length > 0) {
            built.push({
                key: 'header:other',
                resource: '',
                label: t('permission.matrix.other'),
                depth: 0,
                header: true,
                values: orphans.flatMap((resource) => rowValues(resource)),
            });
            built.push(...orphans.map((resource) => leafRow(resource, resource, 1)));
        }

        return built;
    }

    /**
     * the column title: the translated action name when the catalog knows it, the raw action otherwise
     */
    function actionLabel(action: string): string {
        const key = `permission.actions.${action}`;
        const translated = t(key);
        return translated === key ? action : translated;
    }

    /**
     * the checkbox state of a group: all, some (indeterminate) or none of its values ticked
     */
    function groupState(values: string[]): CheckedState {
        const ticked = values.filter((item) => selected.has(item)).length;
        if (ticked === 0) return false;
        return ticked === values.length ? true : 'indeterminate';
    }

    /**
     * tick or untick one permission
     */
    function toggle(permission: string, checked: CheckedState) {
        const next = new Set(value);
        if (checked === true) next.add(permission);
        else next.delete(permission);
        value = [...next];
    }

    /**
     * tick every value of a row, column or the whole grid, or untick them all when they already were
     */
    function toggleGroup(values: string[], checked: CheckedState) {
        if (values.length === 0) return;
        const next = new Set(value);
        for (const item of values) {
            if (checked === true) next.add(item);
            else next.delete(item);
        }
        value = [...next];
    }
</script>

<div class={['permission-matrix', className]} role="group" aria-labelledby={label ? `${id}-label` : undefined} data-disabled={disabled ? '' : undefined}>
    {#each [...selected] as permission (permission)}
        <input type="hidden" name="{name}[]" value={permission} />
    {/each}

    {#if label || modules.length > 0}
        <div class="permission-matrix-top">
            {#if label}
                <span id="{id}-label" class="permission-matrix-label">{label}</span>
            {/if}
            {#if modules.length > 0}
                <Tabs bind:value={mode} class="permission-matrix-modes">
                    <TabsList>
                        <TabsTrigger value="module" {disabled}>{t('permission.matrix.byModule')}</TabsTrigger>
                        <TabsTrigger value="permission" {disabled}>{t('permission.matrix.byPermission')}</TabsTrigger>
                    </TabsList>
                </Tabs>
            {/if}
        </div>
    {/if}

    <div class="permission-matrix-scroll">
        <table class="permission-matrix-table">
            <thead>
                <tr>
                    <th class="permission-matrix-corner">
                        <span class="permission-matrix-head">
                            <Checkbox
                                checked={groupState(allValues)}
                                disabled={disabled || allValues.length === 0}
                                onCheckedChange={(checked) => toggleGroup(allValues, checked)}
                                aria-label={t('permission.matrix.all')}
                            />
                            <span>{t('permission.matrix.all')}</span>
                        </span>
                    </th>
                    {#each actions as action (action)}
                        {@const values = columnValues(action)}
                        <th class="permission-matrix-col-head">
                            <span class="permission-matrix-head">
                                <Checkbox checked={groupState(values)} {disabled} onCheckedChange={(checked) => toggleGroup(values, checked)} aria-label={actionLabel(action)} />
                                <span>{actionLabel(action)}</span>
                            </span>
                        </th>
                    {/each}
                </tr>
            </thead>
            <tbody>
                {#each rows as row (row.key)}
                    {#if row.header}
                        <tr class={row.depth === 0 ? 'permission-matrix-group-row' : 'permission-matrix-parent-row'}>
                            <th class="permission-matrix-row-head" data-depth={row.depth} colspan={actions.length + 1}>{row.label}</th>
                        </tr>
                    {:else}
                        <tr class="permission-matrix-row">
                            <th class="permission-matrix-row-head" data-depth={row.depth}>
                                <span class="permission-matrix-head">
                                    <Checkbox checked={groupState(row.values)} {disabled} onCheckedChange={(checked) => toggleGroup(row.values, checked)} aria-label={row.label} />
                                    <span>{row.label}</span>
                                </span>
                            </th>
                            {#each actions as action (action)}
                                {@const permission = cells.get(cellKey(row.resource, action))}
                                <td class="permission-matrix-cell">
                                    {#if permission}
                                        <Checkbox
                                            checked={selected.has(permission)}
                                            {disabled}
                                            onCheckedChange={(checked) => toggle(permission, checked)}
                                            aria-label="{row.label} {actionLabel(action)}"
                                        />
                                    {:else}
                                        <span class="permission-matrix-dash">—</span>
                                    {/if}
                                </td>
                            {/each}
                        </tr>
                    {/if}
                {:else}
                    <tr>
                        <td class="permission-matrix-empty" colspan={actions.length + 1}>{t('common.noData')}</td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    <FieldError errors={[{ message: error }]} />
</div>
