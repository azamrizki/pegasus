<!--
@component
DataTableExport — the "Export" menu at the left of the toolbar: download the view as CSV / Excel (when the module
exports) and copy the page's rows as tab-separated text. Sharing a link to the view is the toolbar's Share button.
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
    }

    /**
     * define props
     */
    let { exportable = false, ondownload, oncopyrows }: Props = $props();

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
            <Button {...props} variant="outline" size="sm" class="data-table-export" aria-label={t('common.export')} title={t('common.export')}>
                <Icon name="download" />
                <span class="data-table-button-label">{t('common.export')}</span>
                <Icon name="chevron-down" class="data-table-chevron" />
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="start" class="data-table-menu">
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
    </DropdownMenuContent>
</DropdownMenu>
