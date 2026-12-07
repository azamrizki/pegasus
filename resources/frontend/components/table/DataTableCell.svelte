<!--
@component
DataTableCell — the one cell shape of a DataTable: a main line and an optional muted second line, both one line
high and cut with an ellipsis, plus a copy button that shows on row hover. Columns with `sub` / `copy` use it
by themselves; a cell snippet can use it for custom content.

```svelte
{#snippet user({ row }: { row: Row })}
    <DataTableCell value={row.username} sub={row.fullname} copy strong />
{/snippet}
{#snippet stamp({ row }: { row: Row })}
    <DataTableCell value={row.created_at} sub={row.created_by} subIcon="user" />
{/snippet}
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { copyText } from '@/frontend/utils/clipboard';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        /** the main line; empty shows `—` */
        value?: string | number | null;
        /** the muted second line */
        sub?: string | number | null;
        /** a small icon before the second line */
        subIcon?: IconName;
        /** a copy button for the main value (true) or for the given text */
        copy?: boolean | string;
        /** medium weight on the main line */
        strong?: boolean;
        /** codes and numbers: fixed-width digits */
        mono?: boolean;
        /** custom main content (replaces `value`) */
        children?: Snippet;
        class?: string;
    }

    /**
     * define props
     */
    let { value, sub, subIcon, copy = false, strong = false, mono = false, children, class: className }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     */
    const blank = $derived(value === null || value === undefined || value === '');
    const copyValue = $derived(typeof copy === 'string' ? copy : blank ? '' : String(value));

    /**
     * copy the value without opening the row
     */
    async function onCopy(event: MouseEvent) {
        event.stopPropagation();
        if (await copyText(copyValue)) toast.success(t('table.valueCopied'), copyValue);
        else toast.error(t('table.copyFailed'));
    }
</script>

<div class={['data-table-cell', className]}>
    <span class={['data-table-cell-main', { 'data-table-cell-strong': strong, 'data-table-cell-mono': mono }]}>
        <span class="data-table-cell-text">
            {#if children}
                {@render children()}
            {:else if blank}
                <span class="data-table-blank">—</span>
            {:else}
                {value}
            {/if}
        </span>
        {#if copy && copyValue}
            <button type="button" class="data-table-copy" aria-label={t('table.copyValue')} title={t('table.copyValue')} onclick={onCopy}>
                <Icon name="tabler:copy" />
            </button>
        {/if}
    </span>
    {#if sub !== null && sub !== undefined && sub !== ''}
        <span class="data-table-cell-sub">
            {#if subIcon}
                <Icon name={subIcon} />
            {/if}
            <span class="data-table-cell-text">{sub}</span>
        </span>
    {/if}
</div>
