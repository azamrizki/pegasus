<!--
@component
DataTableFilter — one field of the DataTable filter panel (and of the mobile filter sheet): label, an optional hint
on the right, and a dot while the field differs from the applied filters. Bind the control to `table.filters.<name>`.

```svelte
{#snippet filters(table)}
    <DataTableFilter label="common.status" name="active" for="operator-filter-active">
        <FormSelect id="operator-filter-active" bind:value={table.filters.active} emptyLabel={t('common.placeholderAll')} options={…} />
    </DataTableFilter>
    <DataTableFilter label="log.filter.period" name={['from', 'to']} span={2}><DatePicker …/><DatePicker …/></DataTableFilter>
{/snippet}
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { getTableContext } from './context';

    import { Label } from '@/frontend/components/ui/label';

    /**
     * define types
     */
    interface Props {
        /** an i18n key (or plain text) */
        label: string;
        /** a short muted note right of the label (unit, format) */
        hint?: string;
        /** the filter key(s) the field edits, for the "changed, not applied" dot */
        name?: string | string[];
        /** the id of the control, for the label */
        for?: string;
        /** columns taken in the panel grid (1, 2 or 4) */
        span?: 1 | 2 | 4;
        class?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { label, hint, name, for: control, span = 1, class: className, children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const table = getTableContext();

    /**
     * define variable
     */
    const keys = $derived(name === undefined ? [] : Array.isArray(name) ? name : [name]);
    const dirty = $derived(keys.length > 0 && table.isDirty(...keys));
</script>

<div class={['data-table-filter', className]} data-span={span}>
    <div class="data-table-filter-label">
        <Label for={control}>{t(label)}</Label>
        {#if dirty}
            <span class="data-table-dirty" title={t('table.pending', { count: 1 })}></span>
        {/if}
        {#if hint}
            <span class="data-table-filter-hint">{t(hint)}</span>
        {/if}
    </div>
    {@render children?.()}
</div>
