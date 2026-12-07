<script lang="ts">
    /**
     * define import
     */
    import type { ChartConfig } from '@/frontend/components/ui/chart';
    import type { HorizonSnapshot } from './types';

    import { onMount } from 'svelte';
    import { CartesianGrid, Line, LineChart, XAxis, YAxis } from '@/frontend/components/core/chart';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import {
        ChartContainer,
        ChartLegend,
        ChartLegendContent,
        ChartTooltip,
        ChartTooltipContent,
    } from '@/frontend/components/ui/chart';
    import { Empty, EmptyDescription, EmptyHeader } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { requestJson } from './http';

    import HorizonController from '@/frontend/actions/Modules/Monitoring/Http/Controllers/HorizonController';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * A newer queue selection wins: the snapshots of an older one that answers late are dropped.
     */
    let queues = $state.raw<string[]>([]);
    let jobs = $state.raw<string[]>([]);
    let selected = $state<string | null>(null);
    let snapshots = $state.raw<HorizonSnapshot[]>([]);
    let loadingSnapshots = $state(false);
    const chartConfig = $derived({
        throughput: { label: t('horizon.throughput'), color: 'var(--chart-1)' },
        runtime: { label: t('horizon.runtimeSeconds'), color: 'var(--chart-2)' },
    } satisfies ChartConfig);

    /**
     * fetch the measured queue and job names; a failure shows empty lists
     */
    async function loadLists() {
        try {
            [queues, jobs] = await Promise.all([
                requestJson<string[]>(HorizonController.queueMetrics.url()),
                requestJson<string[]>(HorizonController.jobMetrics.url()),
            ]);
        } catch {
            queues = [];
            jobs = [];
        }
    }

    /**
     * show the throughput and runtime of a queue over time
     */
    async function selectQueue(queue: string) {
        selected = queue;
        loadingSnapshots = true;
        try {
            const result = await requestJson<HorizonSnapshot[]>(HorizonController.queueMetric.url(encodeURIComponent(queue)));
            if (selected === queue) snapshots = result;
        } catch {
            if (selected === queue) snapshots = [];
        } finally {
            if (selected === queue) loadingSnapshots = false;
        }
    }

    /**
     * load the lists once the tab opens
     */
    onMount(() => {
        void loadLists();
    });
</script>

<div class="horizon-metrics">
    <div class="horizon-metrics-lists">
        <Card>
            <CardHeader>
                <CardTitle class="horizon-panel-title">{t('horizon.measuredQueues')}</CardTitle>
            </CardHeader>
            <CardContent>
                {#if !queues.length}
                    <Empty>
                        <EmptyHeader><EmptyDescription>{t('horizon.empty.metrics')}</EmptyDescription></EmptyHeader>
                    </Empty>
                {:else}
                    <ul class="horizon-metric-list">
                        {#each queues as queue (queue)}
                            <li>
                                <button
                                    type="button"
                                    class="horizon-metric-item"
                                    data-active={selected === queue ? '' : undefined}
                                    onclick={() => void selectQueue(queue)}
                                >
                                    <Icon name="tabler:stack-2" />
                                    {queue}
                                </button>
                            </li>
                        {/each}
                    </ul>
                {/if}
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle class="horizon-panel-title">{t('horizon.measuredJobs')}</CardTitle>
            </CardHeader>
            <CardContent>
                {#if !jobs.length}
                    <Empty>
                        <EmptyHeader><EmptyDescription>{t('horizon.empty.metrics')}</EmptyDescription></EmptyHeader>
                    </Empty>
                {:else}
                    <ul class="horizon-metric-list">
                        {#each jobs as job (job)}
                            <li class="horizon-metric-item" data-static="">
                                <Icon name="tabler:briefcase" />
                                {job}
                            </li>
                        {/each}
                    </ul>
                {/if}
            </CardContent>
        </Card>
    </div>

    {#if selected}
        <Card>
            <CardHeader>
                <CardTitle class="horizon-panel-title">{selected}</CardTitle>
            </CardHeader>
            <CardContent>
                {#if loadingSnapshots}
                    <div class="horizon-chart-state"><Spinner /></div>
                {:else if !snapshots.length}
                    <Empty>
                        <EmptyHeader><EmptyDescription>{t('horizon.empty.snapshots')}</EmptyDescription></EmptyHeader>
                    </Empty>
                {:else}
                    <ChartContainer config={chartConfig} class="horizon-chart">
                        <LineChart data={snapshots} margin={{ left: 0, right: 0 }}>
                            <CartesianGrid vertical={false} />
                            <XAxis dataKey="label" tickLine={false} axisLine={false} tickMargin={8} minTickGap={24} />
                            <YAxis yAxisId="throughput" tickLine={false} axisLine={false} width={40} allowDecimals={false} />
                            <YAxis yAxisId="runtime" orientation="right" tickLine={false} axisLine={false} width={48} />
                            <ChartTooltip cursor={false}>
                                {#snippet content(props)}
                                    <ChartTooltipContent {...props} indicator="dot" />
                                {/snippet}
                            </ChartTooltip>
                            <ChartLegend>
                                {#snippet content(props)}
                                    <ChartLegendContent {...props} />
                                {/snippet}
                            </ChartLegend>
                            <Line yAxisId="throughput" dataKey="throughput" type="monotone" stroke="var(--color-throughput)" strokeWidth={2} dot={false} />
                            <Line yAxisId="runtime" dataKey="runtime" type="monotone" stroke="var(--color-runtime)" strokeWidth={2} dot={false} />
                        </LineChart>
                    </ChartContainer>
                {/if}
            </CardContent>
        </Card>
    {/if}
</div>
