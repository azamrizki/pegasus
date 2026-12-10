<!--
@component
DataTableCheckbox — the selection checkbox of a list: one row, one card, or "all" (`indeterminate` while only some are
selected). It is not a form field (nothing is sent), so it carries no label of its own: give it `label` for screen
readers. Used by DataTable and by pages with their own list (the file manager).

```svelte
<DataTableCheckbox checked={selection.has(key)} label={t('table.selectRow')} onchange={() => toggle(entry)} />
<DataTableCheckbox checked={all ? true : some ? 'indeterminate' : false} label={t('table.selectAll')} onchange={toggleAll} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { Checkbox } from '@/frontend/components/form/controls/checkbox';

    /**
     * define types
     */
    interface Props {
        checked: boolean | 'indeterminate';
        /** the accessible name */
        label: string;
        disabled?: boolean;
        /** the new state: true when it becomes checked */
        onchange: (checked: boolean) => void;
        class?: string;
    }

    /**
     * define props
     */
    let { checked, label, disabled = false, onchange, class: className }: Props = $props();
</script>

<Checkbox class={['data-table-checkbox', className]} {checked} {disabled} aria-label={label} onCheckedChange={(next) => onchange(next === true)} />
