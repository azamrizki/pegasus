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
    import type { ChartRange, ChartSeries } from '@/frontend/components/chart';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { setLayoutProps } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import DashboardController from '@/frontend/wayfinder/actions/App/Http/Controllers/DashboardController';
    import { EmptyState, PageTitle, StatCard, StatGrid } from '@/frontend/components/page';
    import { AreaChart, ChartRangeSelect, PieChart } from '@/frontend/components/chart';
    import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Progress } from '@/frontend/components/ui/progress';
    import { Skeleton } from '@/frontend/components/ui/skeleton';

    /**
     * define types
     */
    interface Stats {
        total_users: number;
        active_users: number;
        blocked: number;
        online_now: number;
        new_today: number;
        new_yesterday: number;
        new_week: number;
    }

    interface RoleCount {
        name: string;
        count: number;
    }

    interface ActivityItem {
        id: number;
        event: string;
        subject: string | null;
        actor: string | null;
        at: string | null;
    }

    interface ChartPoint {
        date: string;
        count: number;
    }

    interface Props {
        stats: Stats;
        roles: RoleCount[];
        activity: ActivityItem[];
        ranges: string[];
    }

    /**
     * define props
     */
    let { stats, roles, activity, ranges }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();
    const { t } = i18n;

    setLayoutProps({ title: t('common.dashboard') });

    /**
     * define variable
     *
     * The chart is fetched in the browser (it starts as a skeleton, also during SSR) and again on every range change.
     */
    let range = $state('7d');
    let points = $state.raw<ChartPoint[]>([]);
    let loading = $state(true);

    const numberFormat = $derived(new Intl.NumberFormat(i18n.locale));

    const activeShare = $derived(stats.total_users ? Math.round((stats.active_users / stats.total_users) * 100) : 0);
    const onlineShare = $derived(stats.active_users ? Math.round((stats.online_now / stats.active_users) * 100) : 0);
    const todayDelta = $derived(stats.new_today - stats.new_yesterday);
    const todayTrend = $derived(todayDelta > 0 ? 'up' : todayDelta < 0 ? 'down' : 'flat');

    const rangeOptions = $derived<ChartRange[]>(ranges.map((value) => ({ value, label: t(`dashboard.range${value}`) })));
    const chartSeries = $derived<ChartSeries[]>([{ key: 'count', label: t('dashboard.totalOperators') }]);
    const chartTotal = $derived(points.reduce((sum, point) => sum + point.count, 0));
    const chartPeak = $derived(points.reduce((peak, point) => Math.max(peak, point.count), 0));

    /**
     * The donut colors its slices with the chart palette in order; the legend list below repeats that order.
     */
    const roleTotal = $derived(roles.reduce((sum, role) => sum + role.count, 0));

    const eventIcons: Record<string, IconName> = {
        created: 'tabler:plus',
        updated: 'tabler:pencil',
        deleted: 'tabler:trash',
        force_deleted: 'tabler:flame',
        restored: 'tabler:arrow-back-up',
        login: 'tabler:login-2',
        logout: 'tabler:logout-2',
        login_failed: 'tabler:alert-triangle',
    };

    onMount(() => {
        void loadChart();
    });

    /**
     * every figure on the page goes through the active locale's number format
     */
    function format(value: number): string {
        return numberFormat.format(value);
    }

    /**
     * fetch the signup counts of the selected range; a failure leaves an empty chart
     */
    async function loadChart() {
        loading = true;
        try {
            const response = await fetch(DashboardController.chart.url({ query: { range } }), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            points = response.ok ? ((await response.json()) as ChartPoint[]) : [];
        } catch {
            points = [];
        } finally {
            loading = false;
        }
    }

    /**
     * `MM-DD` of a `Y-m-d` axis tick
     */
    function shortDate(value: unknown): string {
        return String(value).slice(5);
    }

    /**
     * the event in words; an event without a translation is shown as sent
     */
    function eventLabel(event: string): string {
        const key = `dashboard.event.${event}`;
        const label = t(key);
        return label === key ? event : label;
    }
</script>

<PageTitle title={t('common.dashboard')} />

<div class="dashboard">
    <StatGrid>
        <StatCard title={t('dashboard.totalUsers')} value={stats.total_users} icon="tabler:users" tone="info" note={t('dashboard.newThisWeek', { count: format(stats.new_week) })} />
        <StatCard title={t('dashboard.activeUsers')} value={stats.active_users} icon="tabler:user-check" tone="success" note={t('dashboard.blockedCount', { count: format(stats.blocked) })}>
            <Progress value={activeShare} class="dashboard-stat-progress" />
        </StatCard>
        <StatCard title={t('dashboard.onlineNow')} value={stats.online_now} icon="tabler:activity-heartbeat" tone="info" note={t('dashboard.onlineShare', { percent: onlineShare })} />
        <StatCard
            title={t('dashboard.newToday')}
            value={stats.new_today}
            icon="tabler:user-plus"
            tone="warning"
            delta={`${todayDelta > 0 ? '+' : ''}${format(todayDelta)}`}
            trend={todayTrend}
            note={t('dashboard.vsYesterday')}
        />
    </StatGrid>

    <div class="dashboard-row">
        <Card class="dashboard-chart">
            <CardHeader>
                <CardTitle>{t('dashboard.chartTitle')}</CardTitle>
                <CardDescription>{t('dashboard.chartSubtitle')}</CardDescription>
                <CardAction>
                    <ChartRangeSelect ranges={rangeOptions} bind:value={range} onchange={() => void loadChart()} />
                </CardAction>
            </CardHeader>
            <CardContent class="dashboard-chart-body">
                <dl class="dashboard-chart-summary">
                    <div>
                        <dt>{t('dashboard.rangeTotal')}</dt>
                        <dd>{format(chartTotal)}</dd>
                    </div>
                    <div>
                        <dt>{t('dashboard.rangePeak')}</dt>
                        <dd>{format(chartPeak)}</dd>
                    </div>
                </dl>
                {#if loading && points.length === 0}
                    <Skeleton class="dashboard-chart-skeleton" />
                {:else}
                    <AreaChart
                        data={points}
                        x="date"
                        series={chartSeries}
                        curve="monotone"
                        gradient
                        xFormat={shortDate}
                        yAxis={{ width: 32, decimals: false }}
                        tooltip={{ indicator: 'dot' }}
                        height={250}
                    />
                {/if}
            </CardContent>
        </Card>

        <Card class="dashboard-roles">
            <CardHeader>
                <CardTitle>{t('dashboard.roleDistribution')}</CardTitle>
                <CardDescription>{t('dashboard.roleDistributionSubtitle')}</CardDescription>
            </CardHeader>
            <CardContent>
                {#if roleTotal > 0}
                    <PieChart data={roles} value="count" name="name" donut centerValue={roleTotal} centerLabel={t('dashboard.totalOperators')} />
                    <ul class="dashboard-legend">
                        {#each roles as role, index (role.name)}
                            <li class="dashboard-legend-item" style:--legend-color={`var(--chart-${(index % 5) + 1})`}>
                                <span class="dashboard-legend-dot"></span>
                                <span class="dashboard-legend-name">{role.name}</span>
                                <span class="dashboard-legend-count">{format(role.count)}</span>
                                <span class="dashboard-legend-percent">{Math.round((role.count / roleTotal) * 100)}%</span>
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <EmptyState icon="tabler:chart-donut" description={t('common.noData')} />
                {/if}
            </CardContent>
        </Card>
    </div>

    <Card class="dashboard-activity">
        <CardHeader>
            <CardTitle>{t('dashboard.recentActivity')}</CardTitle>
            <CardDescription>{t('dashboard.recentActivitySubtitle')}</CardDescription>
            {#if activity.length}
                <CardAction>
                    <span class="dashboard-activity-count">
                        <Icon name="tabler:bolt" />
                        {t('dashboard.eventCount', { count: format(activity.length) })}
                    </span>
                </CardAction>
            {/if}
        </CardHeader>
        <CardContent>
            {#if activity.length}
                <ul class="dashboard-feed">
                    {#each activity as item (item.id)}
                        <li class="dashboard-feed-item" data-event={item.event}>
                            <span class="dashboard-feed-icon"><Icon name={eventIcons[item.event] ?? 'tabler:activity'} /></span>
                            <div class="dashboard-feed-body">
                                <p class="dashboard-feed-title">
                                    {item.actor ?? t('dashboard.systemActor')}
                                    <span class="dashboard-feed-event">{eventLabel(item.event)}</span>
                                </p>
                                {#if item.subject}
                                    <span class="dashboard-feed-subject">
                                        <Icon name="tabler:box" />
                                        {item.subject}
                                    </span>
                                {/if}
                            </div>
                            <span class="dashboard-feed-time">{item.at ?? ''}</span>
                        </li>
                    {/each}
                </ul>
            {:else}
                <EmptyState icon="tabler:history" description={t('common.noData')} />
            {/if}
        </CardContent>
    </Card>
</div>
