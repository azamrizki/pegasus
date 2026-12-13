<script lang="ts">
    /**
     * define import
     */
    import type { RowKey, TableColumn } from '@/frontend/composables/useTable.svelte';
    import type { StatTrend } from '@/frontend/components/page';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';
    import { useToast } from '@/frontend/composables/useToast';
    import { copyText } from '@/frontend/utils/clipboard';

    import ShowcaseTableController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseTableController';
    import { StatCard, StatGrid } from '@/frontend/components/page';
    import { NumberElement, SelectElement } from '@/frontend/components/form';
    import { DataTable, DataTableCell } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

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
        url: ShowcaseTableController.index.url(),
        tableUrl: ShowcaseTableController.rows.url(),
        sortColumn: 'requested_at',
        sortDir: 'desc',
        filters: { period: '7d', status: '', type: '', bank: '', amount_min: '', amount_max: '' },
        filterLabels: {
            period: { label: 'showcase.table.filter.period', format: (value) => t(`showcase.table.periods.${String(value)}`) },
            status: { label: 'showcase.table.filter.status', format: (value) => t(`showcase.table.statuses.${String(value)}`) },
            type: { label: 'showcase.table.filter.type', format: (value) => t(`showcase.table.types.${String(value)}`) },
            bank: 'showcase.table.filter.bank',
            amount_min: { label: 'showcase.table.filter.amount', format: (value) => `≥ ${money(value)}` },
            amount_max: { label: 'showcase.table.filter.amount', format: (value) => `≤ ${money(value)}` },
        },
        autoRefresh: 30,
    });

    /**
     * define variable
     */
    const periods = ['today', 'yesterday', '7d', '30d'];
    const statuses: Status[] = ['accepted', 'pending', 'processing', 'rejected'];
    const banks = ['BCA', 'BNI', 'BRI', 'CIMB', 'Mandiri'];

    const columns: TableColumn<Row>[] = [
        { key: 'ref', label: 'showcase.table.columns.reference', cell: reference, text: (row) => row.ref },
        { key: 'username', label: 'showcase.table.columns.user', sub: 'fullname', copy: true },
        { key: 'type', label: 'showcase.table.columns.type', sortable: false, cell: kind, text: (row) => t(`showcase.table.types.${row.type}`) },
        { key: 'bank', label: 'showcase.table.columns.bank', sortable: false, cell: bank, text: (row) => `${row.bank} ${row.account}` },
        { key: 'amount', label: 'showcase.table.columns.amount', align: 'right', total: true, format: (value) => money(value), class: 'showcase-table-amount' },
        { key: 'status', label: 'showcase.table.columns.status', sortable: false, cell: status, text: (row) => t(`showcase.table.statuses.${row.status}`), card: 'head' },
        { key: 'requested_at', label: 'showcase.table.columns.requested', cell: requested },
        { key: 'processed_at', label: 'showcase.table.columns.processed', cell: processed },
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
     * a sample action: nothing is saved
     */
    function sampleOnly(title: string) {
        toast.info(title, t('showcase.table.sampleOnly'));
    }

    /**
     * a bulk action on the selected rows
     */
    function bulkAction(title: string, keys: RowKey[], clear: () => void) {
        sampleOnly(`${title} · ${t('table.selectedCount', { count: keys.length })}`);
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

    const deposits = $derived(delta(stats.deposits));
    const withdrawals = $derived(delta(stats.withdrawals));
    const net = $derived(delta(stats.net));
</script>

{#snippet reference({ row }: { row: Row })}
    <DataTableCell value={row.ref} sub={row.channel} copy mono />
{/snippet}

{#snippet kind({ row }: { row: Row })}
    <span class="showcase-table-type" data-kind={row.type}>
        <Icon name={row.type === 'deposit' ? 'arrow-down' : 'arrow-up'} />
        {t(`showcase.table.types.${row.type}`)}
    </span>
{/snippet}

{#snippet bank({ row }: { row: Row })}
    <DataTableCell value={row.bank} sub={row.account} />
{/snippet}

{#snippet status({ row }: { row: Row })}
    <Badge variant="outline" class="showcase-table-status" data-status={row.status}>{t(`showcase.table.statuses.${row.status}`)}</Badge>
{/snippet}

{#snippet requested({ row }: { row: Row })}
    <DataTableCell value={row.requested_at} sub={row.requested_by} subIcon="user" />
{/snippet}

{#snippet processed({ row }: { row: Row })}
    <DataTableCell value={row.processed_at} sub={row.processed_by} subIcon="user" />
{/snippet}

<div class="showcase-table">

    <StatGrid>
        <StatCard
            title={t('showcase.table.stats.deposits')}
            value={stats.deposits.amount}
            prefix="IDR"
            icon="arrow-down"
            tone="success"
            delta={deposits?.text}
            trend={deposits?.trend}
            note={t('showcase.table.stats.vsYesterday')}
            extra={t('showcase.table.stats.count', { count: money(stats.deposits.count) })}
        />
        <StatCard
            title={t('showcase.table.stats.withdrawals')}
            value={stats.withdrawals.amount}
            prefix="IDR"
            icon="arrow-up"
            tone="destructive"
            delta={withdrawals?.text}
            trend={withdrawals?.trend}
            note={t('showcase.table.stats.vsYesterday')}
            extra={t('showcase.table.stats.count', { count: money(stats.withdrawals.count) })}
        />
        <StatCard
            title={t('showcase.table.stats.net')}
            value={stats.net.amount}
            prefix="IDR"
            icon="trending-up"
            tone="info"
            delta={net?.text}
            trend={net?.trend}
            note={t('showcase.table.stats.vsYesterday')}
            extra={t('showcase.table.stats.inMinusOut')}
        />
        <StatCard
            title={t('showcase.table.stats.pending')}
            value={stats.pending.amount}
            prefix="IDR"
            icon="tabler:clock"
            tone="warning"
            delta={t('showcase.table.stats.waiting', { count: money(stats.pending.count) })}
            trend="flat"
            note={stats.pending.oldest ? t('showcase.table.stats.oldest', { date: stats.pending.oldest.slice(0, 10) }) : undefined}
        />
    </StatGrid>

    <DataTable {table} {columns} numbered searchPlaceholder={t('showcase.table.search')} filterHint={t('showcase.table.filter.defaults')}>
        {#snippet toolbar()}
            <Button size="sm" onclick={() => sampleOnly(t('showcase.table.new'))}>
                <Icon name="plus" />
                {t('showcase.table.new')}
            </Button>
        {/snippet}
        {#snippet filters()}
            <SelectElement name="period" label={t('showcase.table.filter.period')} emptyLabel={t('showcase.table.filter.any')} options={periods.map((period) => ({ value: period, label: t(`showcase.table.periods.${period}`) }))} />
            <SelectElement name="status" label={t('showcase.table.filter.status')} emptyLabel={t('showcase.table.filter.any')} options={statuses.map((value) => ({ value, label: t(`showcase.table.statuses.${value}`) }))} />
            <SelectElement name="type" label={t('showcase.table.filter.type')} emptyLabel={t('showcase.table.filter.any')} options={[{ value: 'deposit', label: t('showcase.table.types.deposit') }, { value: 'withdraw', label: t('showcase.table.types.withdraw') }]} />
            <SelectElement name="bank" label={t('showcase.table.filter.bank')} emptyLabel={t('showcase.table.filter.any')} options={banks.map((value) => ({ value, label: value }))} />
            <NumberElement name="amount_min" label="{t('showcase.table.filter.amount')} · {t('showcase.table.filter.amountMin')}" min={0} decimals={0} step={10000} suffix="IDR" />
            <NumberElement name="amount_max" label="{t('showcase.table.filter.amount')} · {t('showcase.table.filter.amountMax')}" min={0} decimals={0} step={10000} suffix="IDR" />
        {/snippet}
        {#snippet bulk({ keys, clear })}
            <Button size="sm" variant="outline" onclick={() => bulkAction(t('showcase.table.actions.approve'), keys, clear)}>
                <Icon name="check" />
                {t('showcase.table.actions.approve')}
            </Button>
            <Button size="sm" variant="outline" onclick={() => bulkAction(t('showcase.table.actions.reject'), keys, clear)}>
                <Icon name="x" />
                {t('showcase.table.actions.reject')}
            </Button>
        {/snippet}
        {#snippet menu({ row }: { row: Row })}
            <DropdownMenuLabel>{row.ref}</DropdownMenuLabel>
            <DropdownMenuItem onSelect={() => sampleOnly(t('showcase.table.actions.view'))}>
                <Icon name="file-text" />
                {t('showcase.table.actions.view')}
            </DropdownMenuItem>
            {#if row.status === 'pending' || row.status === 'processing'}
                <DropdownMenuItem onSelect={() => sampleOnly(t('showcase.table.actions.approve'))}>
                    <Icon name="check" />
                    {t('showcase.table.actions.approve')}
                </DropdownMenuItem>
            {/if}
            <DropdownMenuSeparator />
            <DropdownMenuItem onSelect={() => copyRef(row)}>
                <Icon name="tabler:copy" />
                {t('showcase.table.actions.copyRef')}
            </DropdownMenuItem>
            <DropdownMenuItem onSelect={() => onlyUser(row)}>
                <Icon name="list-filter" />
                {t('showcase.table.actions.onlyUser')}
            </DropdownMenuItem>
            {#if row.status === 'pending' || row.status === 'processing'}
                <DropdownMenuSeparator />
                <DropdownMenuItem variant="destructive" onSelect={() => sampleOnly(t('showcase.table.actions.reject'))}>
                    <Icon name="x" />
                    {t('showcase.table.actions.reject')}
                </DropdownMenuItem>
            {/if}
        {/snippet}
    </DataTable>
</div>
