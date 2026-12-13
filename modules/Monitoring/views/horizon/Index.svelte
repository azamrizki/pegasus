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
    import type { HorizonPeriods, HorizonStats } from './partials/types';

    import { onMount } from 'svelte';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';
    import { useCan } from '@/frontend/composables/useCan';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { requestJson } from './partials/http';

    import HorizonController from '@/frontend/wayfinder/actions/Modules/Monitoring/Http/Controllers/HorizonController';
    import { PageTitle } from '@/frontend/components/page';
    import Dashboard from './partials/Dashboard.svelte';
    import JobList from './partials/JobList.svelte';
    import Metrics from './partials/Metrics.svelte';
    import Monitoring from './partials/Monitoring.svelte';
    import Workload from './partials/Workload.svelte';

    /**
     * define types
     */
    interface Props {
        periods: HorizonPeriods;
        pollInterval: number;
    }

    /**
     * define props
     */
    let { periods, pollInterval }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const can = useCan();

    /**
     * define variable
     *
     * The stats are polled here once and handed to the dashboard tab, so the status bar and the cards never
     * disagree. They start empty, also during SSR, and fill in once the browser fetched them.
     */
    let stats = $state.raw<HorizonStats | null>(null);
    const status = $derived(stats?.status ?? 'inactive');

    /**
     * fetch the headline stats; a failure shows Horizon as inactive
     */
    async function loadStats() {
        try {
            stats = await requestJson<HorizonStats>(HorizonController.stats.url());
        } catch {
            stats = null;
        }
    }

    /**
     * poll the stats while the page is open
     */
    onMount(() => {
        void loadStats();
        const timer = setInterval(() => void loadStats(), pollInterval);

        return () => clearInterval(timer);
    });
</script>

<PageTitle title={t('horizon.title')} />

<div class="horizon">
    <div class="horizon-statusbar">
        <span class="horizon-status" data-status={status}>
            <span class="horizon-status-dot"></span>
            {t(`horizon.status.${status}`)}
        </span>
        <div class="horizon-statusbar-metrics">
            <span><Icon name="tabler:cpu" /> {stats?.processes ?? 0} {t('horizon.processes')}</span>
            <span><Icon name="tabler:bolt" /> {stats?.jobsPerMinute ?? 0} {t('horizon.perMinute')}</span>
            <span><Icon name="tabler:checks" /> {stats?.recentJobs ?? 0} {t('horizon.recent')}</span>
            <span class="horizon-statusbar-failed">
                <Icon name="tabler:alert-triangle" />
                {stats?.failedJobs ?? 0}
                {t('horizon.failed')}
            </span>
        </div>
    </div>

    <Tabs defaultValue="dashboard">
        <TabsList class="horizon-tabs">
            <TabsTrigger value="dashboard"><Icon name="tabler:layout-dashboard" /> {t('horizon.tabs.dashboard')}</TabsTrigger>
            <TabsTrigger value="workload"><Icon name="tabler:stack-2" /> {t('horizon.tabs.workload')}</TabsTrigger>
            <TabsTrigger value="recent"><Icon name="tabler:history" /> {t('horizon.tabs.recent')}</TabsTrigger>
            <TabsTrigger value="failed"><Icon name="tabler:alert-triangle" /> {t('horizon.tabs.failed')}</TabsTrigger>
            <TabsTrigger value="pending"><Icon name="tabler:clock" /> {t('horizon.tabs.pending')}</TabsTrigger>
            <TabsTrigger value="completed"><Icon name="tabler:check" /> {t('horizon.tabs.completed')}</TabsTrigger>
            <TabsTrigger value="metrics"><Icon name="tabler:chart-dots" /> {t('horizon.tabs.metrics')}</TabsTrigger>
            <TabsTrigger value="monitoring"><Icon name="tabler:tags" /> {t('horizon.tabs.monitoring')}</TabsTrigger>
        </TabsList>

        <TabsContent value="dashboard"><Dashboard {stats} {periods} /></TabsContent>
        <TabsContent value="workload"><Workload {pollInterval} /></TabsContent>
        <TabsContent value="recent">
            <JobList url={HorizonController.recentJobs.url()} empty={t('horizon.empty.recent')} />
        </TabsContent>
        <TabsContent value="failed">
            <JobList url={HorizonController.failedJobs.url()} empty={t('horizon.empty.failed')} retryable={can('horizon.update')} />
        </TabsContent>
        <TabsContent value="pending">
            <JobList url={HorizonController.pendingJobs.url()} empty={t('horizon.empty.pending')} />
        </TabsContent>
        <TabsContent value="completed">
            <JobList url={HorizonController.completedJobs.url()} empty={t('horizon.empty.completed')} />
        </TabsContent>
        <TabsContent value="metrics"><Metrics /></TabsContent>
        <TabsContent value="monitoring"><Monitoring /></TabsContent>
    </Tabs>
</div>
