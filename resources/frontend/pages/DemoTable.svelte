<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { FilterValue, RowKey, TableColumn } from '@/frontend/composables/useTable.svelte';
    import type { StatTrend } from '@/frontend/components/stat';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';
    import { useToast } from '@/frontend/composables/useToast';
    import { copyText } from '@/frontend/utils/clipboard';

    import DemoTableController from '@/frontend/actions/App/Http/Controllers/DemoTableController';
    import { StatCard, StatGrid } from '@/frontend/components/stat';
    import { DataTable, DataTableCell, DataTableFilter } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';

    /**
     * define types
     */
    type Status = 'accepted' | 'pending' | 'processing' | 'rejected';
    type Kind = 'deposit' | 'withdraw';

    interface Row {
        id: number;
        ref: string;
        channel: string;
        username: string;
        fullname: string;
        type: Kind;
        bank: string;
        account: string;
        amount: number;
        status: Status;
        requested_at: string;
        requested_by: string;
        processed_at: string | null;
        processed_by: string | null;
    }

    interface Figure {
        amount: number;
        count?: number;
        previous?: number;
        oldest?: string | null;
    }

    interface Props {
        stats: { deposits: Figure; withdrawals: Figure; net: Figure; pending: Figure };
    }

    /**
     * define props
     */
    let { stats }: Props = $props();

    /**
     * define initialization
     */
    const { t, locale } = useI18n();
    const toast = useToast();
    const table = useTable<Row>({
        url: DemoTableController.index.url(),
        tableUrl: DemoTableController.table.url(),
        sortColumn: 'requested_at',
        sortDir: 'desc',
        filters: { period: '7d', status: '', type: '', bank: '', amount_min: '', amount_max: '' },
        filterLabels: {
            period: { label: 'demoTable.filter.period', format: (value) => t(`demoTable.periods.${String(value)}`) },
            status: { label: 'demoTable.filter.status', format: (value) => t(`demoTable.statuses.${String(value)}`) },
            type: { label: 'demoTable.filter.type', format: (value) => t(`demoTable.types.${String(value)}`) },
            bank: 'demoTable.filter.bank',
            amount_min: { label: 'demoTable.filter.amount', format: (value) => `≥ ${money(value)}` },
            amount_max: { label: 'demoTable.filter.amount', format: (value) => `≤ ${money(value)}` },
        },
        autoRefresh: 30,
    });

    /**
     * define variable
     */
    const id = $props.id();
    const periods = ['today', 'yesterday', '7d', '30d'];
    const statuses: Status[] = ['accepted', 'pending', 'processing', 'rejected'];
    const banks = ['BCA', 'BNI', 'BRI', 'CIMB', 'Mandiri'];

    const columns: TableColumn<Row>[] = [
        { key: 'ref', label: 'demoTable.columns.reference', cell: reference, text: (row) => row.ref },
        { key: 'username', label: 'demoTable.columns.user', sub: 'fullname', copy: true },
        { key: 'type', label: 'demoTable.columns.type', sortable: false, cell: kind, text: (row) => t(`demoTable.types.${row.type}`) },
        { key: 'bank', label: 'demoTable.columns.bank', sortable: false, cell: bank, text: (row) => `${row.bank} ${row.account}` },
        { key: 'amount', label: 'demoTable.columns.amount', align: 'right', total: true, format: (value) => money(value), class: 'demo-table-amount' },
        { key: 'status', label: 'demoTable.columns.status', sortable: false, cell: status, text: (row) => t(`demoTable.statuses.${row.status}`) },
        { key: 'requested_at', label: 'demoTable.columns.requested', cell: requested },
        { key: 'processed_at', label: 'demoTable.columns.processed', cell: processed },
    ];

    /**
     * an amount without decimals in the app locale
     */
    function money(value: unknown): string {
        return new Intl.NumberFormat(locale).format(Number(value) || 0);
    }

    /**
     * the change against yesterday as a percentage
     */
    function delta(figure: Figure): { text: string; trend: StatTrend } | null {
        if (!figure.previous) return null;
        const change = ((figure.amount - figure.previous) / Math.abs(figure.previous)) * 100;
        return { text: `${Math.abs(change).toFixed(1)}%`, trend: change >= 0 ? 'up' : 'down' };
    }

    /**
     * a demo action: nothing is saved
     */
    function demoOnly(title: string) {
        toast.info(title, t('demoTable.demoOnly'));
    }

    /**
     * a bulk action on the selected rows
     */
    function bulkAction(title: string, keys: RowKey[], clear: () => void) {
        demoOnly(`${title} · ${t('table.selectedCount', { count: keys.length })}`);
        clear();
    }

    /**
     * copy a reference
     */
    async function copyRef(row: Row) {
        if (await copyText(row.ref)) toast.success(t('table.valueCopied'), row.ref);
    }

    /**
     * narrow the table to one player
     */
    function onlyUser(row: Row) {
        table.search = row.username;
        table.applyFilters();
    }

    /**
     * an amount filter value: digits only, '' when cleared
     */
    function amountValue(value: string): FilterValue {
        const digits = value.replace(/\D/g, '');
        return digits === '' ? '' : digits;
    }

    const deposits = $derived(delta(stats.deposits));
    const withdrawals = $derived(delta(stats.withdrawals));
    const net = $derived(delta(stats.net));
</script>

<svelte:head>
    <title>{t('demoTable.title')}</title>
</svelte:head>

{#snippet reference({ row }: { row: Row })}
    <DataTableCell value={row.ref} sub={row.channel} copy mono />
{/snippet}

{#snippet kind({ row }: { row: Row })}
    <span class="demo-table-type" data-kind={row.type}>
        <Icon name={row.type === 'deposit' ? 'arrow-down' : 'arrow-up'} />
        {t(`demoTable.types.${row.type}`)}
    </span>
{/snippet}

{#snippet bank({ row }: { row: Row })}
    <DataTableCell value={row.bank} sub={row.account} />
{/snippet}

{#snippet status({ row }: { row: Row })}
    <Badge variant="outline" class="demo-table-status" data-status={row.status}>{t(`demoTable.statuses.${row.status}`)}</Badge>
{/snippet}

{#snippet requested({ row }: { row: Row })}
    <DataTableCell value={row.requested_at} sub={row.requested_by} subIcon="user" />
{/snippet}

{#snippet processed({ row }: { row: Row })}
    <DataTableCell value={row.processed_at} sub={row.processed_by} subIcon="user" />
{/snippet}

<div class="demo-table-page">
    <div class="demo-table-heading">
        <div>
            <h1 class="demo-table-title">{t('demoTable.title')}</h1>
            <p class="demo-table-subtitle">{t('demoTable.description')}</p>
        </div>
        <Button onclick={() => demoOnly(t('demoTable.new'))}>
            <Icon name="plus" />
            {t('demoTable.new')}
        </Button>
    </div>

    <StatGrid>
        <StatCard
            title={t('demoTable.stats.deposits')}
            value={stats.deposits.amount}
            prefix="IDR"
            icon="arrow-down"
            tone="success"
            delta={deposits?.text}
            trend={deposits?.trend}
            note={t('demoTable.stats.vsYesterday')}
            extra={t('demoTable.stats.count', { count: money(stats.deposits.count) })}
        />
        <StatCard
            title={t('demoTable.stats.withdrawals')}
            value={stats.withdrawals.amount}
            prefix="IDR"
            icon="arrow-up"
            tone="destructive"
            delta={withdrawals?.text}
            trend={withdrawals?.trend}
            note={t('demoTable.stats.vsYesterday')}
            extra={t('demoTable.stats.count', { count: money(stats.withdrawals.count) })}
        />
        <StatCard
            title={t('demoTable.stats.net')}
            value={stats.net.amount}
            prefix="IDR"
            icon="trending-up"
            tone="info"
            delta={net?.text}
            trend={net?.trend}
            note={t('demoTable.stats.vsYesterday')}
            extra={t('demoTable.stats.inMinusOut')}
        />
        <StatCard
            title={t('demoTable.stats.pending')}
            value={stats.pending.amount}
            prefix="IDR"
            icon="tabler:clock"
            tone="warning"
            delta={t('demoTable.stats.waiting', { count: money(stats.pending.count) })}
            trend="flat"
            note={stats.pending.oldest ? t('demoTable.stats.oldest', { date: stats.pending.oldest.slice(0, 10) }) : undefined}
        />
    </StatGrid>

    <DataTable {table} {columns} selectable numbered searchPlaceholder={t('demoTable.search')} filterHint={t('demoTable.filter.defaults')}>
        {#snippet filters(table)}
            <DataTableFilter label="demoTable.filter.period" name="period" for="{id}-period">
                <NativeSelect id="{id}-period" bind:value={table.filters.period}>
                    <NativeSelectOption value="">{t('demoTable.filter.any')}</NativeSelectOption>
                    {#each periods as period (period)}
                        <NativeSelectOption value={period}>{t(`demoTable.periods.${period}`)}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="demoTable.filter.status" name="status" for="{id}-status">
                <NativeSelect id="{id}-status" bind:value={table.filters.status}>
                    <NativeSelectOption value="">{t('demoTable.filter.any')}</NativeSelectOption>
                    {#each statuses as value (value)}
                        <NativeSelectOption {value}>{t(`demoTable.statuses.${value}`)}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="demoTable.filter.type" name="type" for="{id}-type">
                <NativeSelect id="{id}-type" bind:value={table.filters.type}>
                    <NativeSelectOption value="">{t('demoTable.filter.any')}</NativeSelectOption>
                    <NativeSelectOption value="deposit">{t('demoTable.types.deposit')}</NativeSelectOption>
                    <NativeSelectOption value="withdraw">{t('demoTable.types.withdraw')}</NativeSelectOption>
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="demoTable.filter.bank" name="bank" for="{id}-bank">
                <NativeSelect id="{id}-bank" bind:value={table.filters.bank}>
                    <NativeSelectOption value="">{t('demoTable.filter.any')}</NativeSelectOption>
                    {#each banks as value (value)}
                        <NativeSelectOption {value}>{value}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="demoTable.filter.amount" hint="IDR" name={['amount_min', 'amount_max']} for="{id}-amount-min" span={2}>
                <div class="demo-table-range">
                    <Input
                        id="{id}-amount-min"
                        inputmode="numeric"
                        placeholder={t('demoTable.filter.amountMin')}
                        value={String(table.filters.amount_min ?? '')}
                        oninput={(event) => (table.filters.amount_min = amountValue(event.currentTarget.value))}
                    />
                    <span>–</span>
                    <Input
                        inputmode="numeric"
                        placeholder={t('demoTable.filter.amountMax')}
                        aria-label={t('demoTable.filter.amountMax')}
                        value={String(table.filters.amount_max ?? '')}
                        oninput={(event) => (table.filters.amount_max = amountValue(event.currentTarget.value))}
                    />
                </div>
            </DataTableFilter>
        {/snippet}
        {#snippet bulk({ keys, clear })}
            <Button size="sm" variant="outline" onclick={() => bulkAction(t('demoTable.actions.approve'), keys, clear)}>
                <Icon name="check" />
                {t('demoTable.actions.approve')}
            </Button>
            <Button size="sm" variant="outline" onclick={() => bulkAction(t('demoTable.actions.reject'), keys, clear)}>
                <Icon name="x" />
                {t('demoTable.actions.reject')}
            </Button>
        {/snippet}
        {#snippet menu({ row }: { row: Row })}
            <DropdownMenuLabel>{row.ref}</DropdownMenuLabel>
            <DropdownMenuItem onSelect={() => demoOnly(t('demoTable.actions.view'))}>
                <Icon name="file-text" />
                {t('demoTable.actions.view')}
            </DropdownMenuItem>
            {#if row.status === 'pending' || row.status === 'processing'}
                <DropdownMenuItem onSelect={() => demoOnly(t('demoTable.actions.approve'))}>
                    <Icon name="check" />
                    {t('demoTable.actions.approve')}
                </DropdownMenuItem>
            {/if}
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={() => copyRef(row)}>
                <Icon name="tabler:copy" />
                {t('demoTable.actions.copyRef')}
            </DropdownMenuItem>
            <DropdownMenuItem onSelect={() => onlyUser(row)}>
                <Icon name="list-filter" />
                {t('demoTable.actions.onlyUser')}
            </DropdownMenuItem>
            {#if row.status === 'pending' || row.status === 'processing'}
                <DropdownMenuSeparator />
                <DropdownMenuItem variant="destructive" onSelect={() => demoOnly(t('demoTable.actions.reject'))}>
                    <Icon name="x" />
                    {t('demoTable.actions.reject')}
                </DropdownMenuItem>
            {/if}
        {/snippet}
    </DataTable>
</div>
