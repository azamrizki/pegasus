<!--
@component
DataTableLock — stands in for the selection checkbox of a row that cannot be selected: a lock that tells why in a
tooltip (and as its accessible name), such as "Your own account can't be selected". The reason comes from the table's
`selectHint` option (`table.selectHintOf(row)`).

```svelte
<DataTableLock label={table.selectHintOf(row)} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { Icon } from '@/frontend/components/ui/icon';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define types
     */
    interface Props {
        /** why the row cannot be selected */
        label: string;
        class?: string;
    }

    /**
     * define props
     */
    let { label, class: className }: Props = $props();
</script>

<Tooltip>
    <TooltipTrigger>
        {#snippet child({ props })}
            <button {...props} type="button" class={['data-table-lock', className]} aria-label={label}><Icon name="tabler:lock" /></button>
        {/snippet}
    </TooltipTrigger>
    <TooltipContent>{label}</TooltipContent>
</Tooltip>
