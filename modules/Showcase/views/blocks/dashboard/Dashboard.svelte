<script lang="ts">
    /**
     * define import
     */
    import type { TableColumn } from '@/frontend/composables/useTable.svelte';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';
    import { DAILY_VISITORS, dayName } from '../charts/parts/data';

    import ShowcaseTableController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseTableController';
    import { AreaChart } from '@/frontend/components/chart';
    import { StatCard, StatGrid } from '@/frontend/components/page';
    import { DataTable } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';

    /**
     * define types
     */
    interface Figure {
        amount: number;
        count?: number;
    }

    interface Row {
        id: number;
        ref: string;
        username: string;
        fullname: string;
        amount: number;
        status: string;
        requested_at: string;
    }

    interface Props {
        /** today's figures (TransactionService::stats(), sent by ShowcaseBlockController) */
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
    const table = useTable<Row>({
        url: ShowcaseTableController.index.url(),
        tableUrl: ShowcaseTableController.rows.url(),
        storageKey: 'showcase.blocks.dashboard',
        syncUrl: false,
        sortColumn: 'requested_at',
        sortDir: 'desc',
        perPage: 10,
    });

    /**
     * define variable
     */
    const series = $derived([
        { key: 'mobile', label: t('showcase.blocks.series.mobile') },
        { key: 'desktop', label: t('showcase.blocks.series.desktop') },
    ]);
    const ranges = $derived([
        { value: '90d', label: t('dashboard.range90d'), days: 90 },
        { value: '30d', label: t('dashboard.range30d'), days: 30 },
        { value: '7d', label: t('dashboard.range7d'), days: 7 },
    ]);
    const columns: TableColumn<Row>[] = [
        { key: 'ref', label: 'showcase.table.columns.reference', copy: true },
        { key: 'username', label: 'showcase.table.columns.user', sub: 'fullname' },
        { key: 'amount', label: 'showcase.table.columns.amount', align: 'right', format: (value) => table.formatNumber(Number(value) || 0) },
        { key: 'status', label: 'showcase.table.columns.status', sortable: false, cell: status, card: 'head' },
        { key: 'requested_at', label: 'showcase.table.columns.requested', muted: true },
    ];
</script>

{#snippet status({ row }: { row: Row })}
    <Badge variant="outline">{t(`showcase.table.statuses.${row.status}`)}</Badge>
{/snippet}

<div class="showcase-blocks-dashboard">
    <StatGrid>
        <StatCard title={t('showcase.table.stats.deposits')} value={stats.deposits.amount} prefix="IDR" icon="arrow-down" tone="success" />
        <StatCard title={t('showcase.table.stats.withdrawals')} value={stats.withdrawals.amount} prefix="IDR" icon="arrow-up" tone="destructive" />
        <StatCard title={t('showcase.table.stats.net')} value={stats.net.amount} prefix="IDR" icon="trending-up" tone="info" />
        <StatCard title={t('showcase.table.stats.pending')} value={stats.pending.count ?? 0} icon="clock" tone="warning" />
    </StatGrid>

    <Card>
        <CardHeader>
            <CardTitle>{t('showcase.blocks.dashboard.chartTitle')}</CardTitle>
            <CardDescription>{t('showcase.blocks.dashboard.chartDescription')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AreaChart data={DAILY_VISITORS} x="date" {series} {ranges} gradient stacked height={250} xFormat={dayName(locale)} tooltip={{ labelFormat: dayName(locale) }} />
        </CardContent>
    </Card>

    <DataTable {table} {columns} />
</div>
