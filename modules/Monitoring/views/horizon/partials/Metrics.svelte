<script lang="ts">
    /**
     * define import
     */
    import type { ChartSeries } from '@/frontend/components/chart';
    import type { HorizonSnapshot } from './types';

    import { onMount } from 'svelte';
    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { requestJson } from './http';

    import { EmptyState } from '@/frontend/components/page';
    import HorizonController from '@/frontend/wayfinder/actions/Modules/Monitoring/Http/Controllers/HorizonController';
    import { LineChart } from '@/frontend/components/chart';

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
    const series = $derived<ChartSeries[]>([
        { key: 'throughput', label: t('horizon.throughput') },
        { key: 'runtime', label: t('horizon.runtimeSeconds'), axis: 'right' },
    ]);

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
                    <EmptyState description={t('horizon.empty.metrics')} />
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
                    <EmptyState description={t('horizon.empty.metrics')} />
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
                    <EmptyState description={t('horizon.empty.snapshots')} />
                {:else}
                    <LineChart
                        data={snapshots}
                        x="label"
                        {series}
                        curve="monotone"
                        yAxis={{ decimals: false }}
                        tooltip={{ indicator: 'dot' }}
                        legend
                        height={300}
                    />
                {/if}
            </CardContent>
        </Card>
    {/if}
</div>
