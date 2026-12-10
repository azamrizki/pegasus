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
    import type { ChartConfig } from '@/frontend/components/ui/chart';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { setLayoutProps } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { Area, AreaChart, CartesianGrid, Label, Pie, PieChart, XAxis, YAxis } from '@/frontend/components/core/chart';

    import DashboardController from '@/frontend/actions/App/Http/Controllers/DashboardController';
    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { ChartContainer, ChartTooltip, ChartTooltipContent } from '@/frontend/components/ui/chart';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Skeleton } from '@/frontend/components/ui/skeleton';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';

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

    interface StatCard {
        key: string;
        label: string;
        value: number;
        icon: IconName;
        accent: 'indigo' | 'emerald' | 'sky' | 'amber';
        meta: string;
        metaIcon?: IconName;
        progress?: number;
        delta?: number;
        live?: boolean;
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

    const cards = $derived.by((): StatCard[] => {
        const activeShare = stats.total_users ? Math.round((stats.active_users / stats.total_users) * 100) : 0;
        const onlineShare = stats.active_users ? Math.round((stats.online_now / stats.active_users) * 100) : 0;

        return [
            {
                key: 'total',
                label: t('dashboard.totalUsers'),
                value: stats.total_users,
                icon: 'tabler:users',
                accent: 'indigo',
                metaIcon: 'tabler:calendar-plus',
                meta: t('dashboard.newThisWeek', { count: format(stats.new_week) }),
            },
            {
                key: 'active',
                label: t('dashboard.activeUsers'),
                value: stats.active_users,
                icon: 'tabler:user-check',
                accent: 'emerald',
                progress: activeShare,
                metaIcon: 'tabler:user-off',
                meta: t('dashboard.blockedCount', { count: format(stats.blocked) }),
            },
            {
                key: 'online',
                label: t('dashboard.onlineNow'),
                value: stats.online_now,
                icon: 'tabler:activity-heartbeat',
                accent: 'sky',
                live: true,
                meta: t('dashboard.onlineShare', { percent: onlineShare }),
            },
            {
                key: 'today',
                label: t('dashboard.newToday'),
                value: stats.new_today,
                icon: 'tabler:user-plus',
                accent: 'amber',
                delta: stats.new_today - stats.new_yesterday,
                meta: t('dashboard.vsYesterday'),
            },
        ];
    });

    const chartConfig = $derived({
        count: { label: t('dashboard.totalOperators'), color: 'var(--chart-1)' },
    } satisfies ChartConfig);

    const chartTotal = $derived(points.reduce((sum, point) => sum + point.count, 0));
    const chartPeak = $derived(points.reduce((peak, point) => Math.max(peak, point.count), 0));

    /**
     * The donut keys its slices `role0`, `role1`, ... so role names never have to be valid CSS variable names.
     */
    const roleTotal = $derived(roles.reduce((sum, role) => sum + role.count, 0));
    const roleSlices = $derived(
        roles.map((role, index) => ({ key: `role${index}`, name: role.name, count: role.count, fill: `var(--color-role${index})` })),
    );
    const roleConfig = $derived(
        Object.fromEntries(
            roleSlices.map((slice, index) => [slice.key, { label: slice.name, color: `var(--chart-${(index % 5) + 1})` }]),
        ) satisfies ChartConfig,
    );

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
     * switch the chart range; the toggle group reports '' when the pressed item is clicked again
     */
    function selectRange(value: string) {
        if (!value || value === range) return;
        range = value;
        void loadChart();
    }

    /**
     * `MM-DD` of a `Y-m-d` axis tick
     */
    function shortDate(value: string): string {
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

<AppHead title={t('common.dashboard')} />

<div class="dashboard">
    <div class="dashboard-stats">
        {#each cards as card (card.key)}
            <Card class="dashboard-stat" data-accent={card.accent}>
                <CardContent class="dashboard-stat-body">
                    <div class="dashboard-stat-head">
                        <span class="dashboard-stat-label">{card.label}</span>
                        <span class="dashboard-stat-icon"><Icon name={card.icon} /></span>
                    </div>

                    <p class="dashboard-stat-value">{format(card.value)}</p>

                    {#if card.progress !== undefined}
                        <div class="dashboard-stat-progress" style:--progress={`${card.progress}%`}>
                            <div class="dashboard-stat-progress-fill"></div>
                        </div>
                    {/if}

                    <div class="dashboard-stat-meta">
                        {#if card.live}
                            <span class="dashboard-stat-live" aria-hidden="true"></span>
                        {:else if card.delta !== undefined}
                            <span class="dashboard-stat-delta" data-trend={card.delta > 0 ? 'up' : card.delta < 0 ? 'down' : 'flat'}>
                                <Icon name={card.delta > 0 ? 'tabler:trending-up' : card.delta < 0 ? 'tabler:trending-down' : 'tabler:minus'} />
                                {card.delta > 0 ? '+' : ''}{format(card.delta)}
                            </span>
                        {:else if card.metaIcon}
                            <Icon name={card.metaIcon} />
                        {/if}
                        {card.meta}
                    </div>
                </CardContent>
            </Card>
        {/each}
    </div>

    <div class="dashboard-row">
        <Card class="dashboard-chart">
            <CardHeader>
                <CardTitle>{t('dashboard.chartTitle')}</CardTitle>
                <CardDescription>{t('dashboard.chartSubtitle')}</CardDescription>
                <CardAction>
                    <ToggleGroup type="single" variant="outline" size="sm" value={range} onValueChange={selectRange}>
                        {#each ranges as option (option)}
                            <ToggleGroupItem value={option}>{t(`dashboard.range${option}`)}</ToggleGroupItem>
                        {/each}
                    </ToggleGroup>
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
                    <ChartContainer config={chartConfig} class="dashboard-chart-canvas">
                        <AreaChart data={points} margin={{ left: 0, right: 12 }}>
                            <defs>
                                <linearGradient id="dashboard-fill-count" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="5%" stop-color="var(--color-count)" stop-opacity={0.8} />
                                    <stop offset="95%" stop-color="var(--color-count)" stop-opacity={0.1} />
                                </linearGradient>
                            </defs>
                            <CartesianGrid vertical={false} />
                            <XAxis dataKey="date" tickLine={false} axisLine={false} tickMargin={8} minTickGap={24} tickFormatter={shortDate} />
                            <YAxis tickLine={false} axisLine={false} width={32} allowDecimals={false} />
                            <ChartTooltip cursor={false}>
                                {#snippet content(props)}
                                    <ChartTooltipContent {...props} indicator="dot" />
                                {/snippet}
                            </ChartTooltip>
                            <Area dataKey="count" type="monotone" fill="url(#dashboard-fill-count)" stroke="var(--color-count)" />
                        </AreaChart>
                    </ChartContainer>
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
                    <ChartContainer config={roleConfig} class="dashboard-roles-canvas">
                        <PieChart>
                            <ChartTooltip cursor={false}>
                                {#snippet content(props)}
                                    <ChartTooltipContent {...props} hideLabel />
                                {/snippet}
                            </ChartTooltip>
                            <Pie data={roleSlices} dataKey="count" nameKey="key" innerRadius={60} strokeWidth={5}>
                                <Label>
                                    {#snippet content({ viewBox })}
                                        {#if viewBox && 'cx' in viewBox && 'cy' in viewBox}
                                            <text x={viewBox.cx} y={viewBox.cy} text-anchor="middle" dominant-baseline="middle">
                                                <tspan x={viewBox.cx} y={viewBox.cy} class="dashboard-roles-total">{format(roleTotal)}</tspan><tspan x={viewBox.cx} y={(viewBox.cy || 0) + 24} class="dashboard-roles-caption">{t('dashboard.totalOperators')}</tspan>
                                            </text>
                                        {/if}
                                    {/snippet}
                                </Label>
                            </Pie>
                        </PieChart>
                    </ChartContainer>
                    <ul class="dashboard-legend">
                        {#each roleSlices as slice (slice.key)}
                            <li class="dashboard-legend-item" style:--legend-color={roleConfig[slice.key]?.color}>
                                <span class="dashboard-legend-dot"></span>
                                <span class="dashboard-legend-name">{slice.name}</span>
                                <span class="dashboard-legend-count">{format(slice.count)}</span>
                                <span class="dashboard-legend-percent">{Math.round((slice.count / roleTotal) * 100)}%</span>
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <div class="dashboard-empty">
                        <Icon name="tabler:chart-donut" />
                        <p>{t('common.noData')}</p>
                    </div>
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
                <div class="dashboard-empty">
                    <Icon name="tabler:history" />
                    <p>{t('common.noData')}</p>
                </div>
            {/if}
        </CardContent>
    </Card>
</div>
