<script lang="ts">
    /**
     * define import
     */
    import type { ExportFormat } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        ondownload: (format: ExportFormat) => void;
    }

    /**
     * define props
     */
    let { ondownload }: Props = $props();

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
            <Button {...props} variant="outline" size="sm" aria-label={t('common.export')}>
                <Icon name="download" />
                <span class="data-table-button-label">{t('common.export')}</span>
            </Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent align="end">
        {#each formats as format (format.value)}
            <DropdownMenuItem onSelect={() => ondownload(format.value)}>
                <Icon name={format.icon} />
                {t(format.label)}
            </DropdownMenuItem>
        {/each}
    </DropdownMenuContent>
</DropdownMenu>
