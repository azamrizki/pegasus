<!--
@component
DataTableExport — the share menu of the toolbar: download the view as CSV / Excel (when the module exports), copy
the page's rows as tab-separated text, and copy a link that opens the same view.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ExportFormat } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        /** offer the CSV / Excel downloads */
        exportable?: boolean;
        ondownload: (format: ExportFormat) => void;
        oncopyrows: () => void;
        oncopylink: () => void;
    }

    /**
     * define props
     */
    let { exportable = false, ondownload, oncopyrows, oncopylink }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const formats = [
        { value: 'csv', icon: 'tabler:file-type-csv', label: 'common.exportCsv' },
        { value: 'xlsx', icon: 'tabler:file-spreadsheet', label: 'common.exportXlsx' },
    ] as const;
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button {...props} variant="outline" size="icon-sm" aria-label={t('common.export')} title={t('common.export')}>
                <Icon name="share" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end" class="data-table-menu">
        {#if exportable}
            {#each formats as format (format.value)}
                <DropdownMenuItem onSelect={() => ondownload(format.value)}>
                    <Icon name={format.icon} />
                    {t('common.export')}
                    {t(format.label)}
                </DropdownMenuItem>
            {/each}
            <DropdownMenuSeparator />
        {/if}
        <DropdownMenuItem onSelect={oncopyrows}>
            <Icon name="tabler:copy" />
            {t('table.copyRows')}
        </DropdownMenuItem>
        <DropdownMenuItem onSelect={oncopylink}>
            <Icon name="link" />
            {t('table.copyLink')}
        </DropdownMenuItem>
    </DropdownMenuContent>
</DropdownMenu>
