<script lang="ts">
    /**
     * define import
     */
    import type { BadgeVariant } from '@/frontend/components/ui/badge';
    import type { HorizonJob, HorizonJobPage } from './types';

    import { onMount } from 'svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Empty, EmptyDescription, EmptyHeader, EmptyMedia } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { requestJson } from './http';

    import HorizonController from '@/frontend/actions/Modules/Monitoring/Http/Controllers/HorizonController';

    /**
     * define types
     */
    interface Props {
        url: string;
        empty: string;
        retryable?: boolean;
    }

    /**
     * define props
     */
    let { url, empty, retryable = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     */
    let jobs = $state.raw<HorizonJob[]>([]);
    let total = $state(0);
    let loading = $state(false);
    let retrying = $state<string | null>(null);

    /**
     * the badge look of a job status
     */
    function statusVariant(status: string): BadgeVariant {
        if (status === 'failed') return 'destructive';
        if (status === 'completed') return 'secondary';
        if (status === 'reserved' || status === 'pending') return 'outline';
        return 'ghost';
    }

    /**
     * fetch the job list; a failure shows an empty list
     */
    async function load() {
        loading = true;
        try {
            const page = await requestJson<HorizonJobPage>(url);
            jobs = page.jobs;
            total = page.total;
        } catch {
            jobs = [];
            total = 0;
        } finally {
            loading = false;
        }
    }

    /**
     * push a failed job back onto its queue, then refresh the list
     */
    async function retry(job: HorizonJob) {
        retrying = job.id;
        try {
            await requestJson(HorizonController.retry.url(job.id), 'post');
            toast.success(t('horizon.retryQueued'));
            void load();
        } catch {
            toast.error(t('horizon.retryFailed'));
        } finally {
            retrying = null;
        }
    }

    /**
     * load the list once the tab opens
     */
    onMount(() => {
        void load();
    });
</script>

<Card>
    <CardHeader>
        <CardTitle class="horizon-panel-title">{total} {t('horizon.jobs')}</CardTitle>
        <CardAction>
            <Button variant="outline" size="sm" disabled={loading} onclick={() => void load()}>
                <Icon name="tabler:refresh" class={[{ 'animate-spin': loading }]} />
                {t('horizon.refresh')}
            </Button>
        </CardAction>
    </CardHeader>
    <CardContent>
        {#if !jobs.length}
            <Empty>
                <EmptyHeader>
                    <EmptyMedia variant="icon"><Icon name="tabler:inbox" /></EmptyMedia>
                    <EmptyDescription>{empty}</EmptyDescription>
                </EmptyHeader>
            </Empty>
        {:else}
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('horizon.col.job')}</TableHead>
                        <TableHead>{t('horizon.col.queue')}</TableHead>
                        <TableHead>{t('horizon.col.status')}</TableHead>
                        <TableHead>{t('horizon.col.time')}</TableHead>
                        {#if retryable}
                            <TableHead class="horizon-end">{t('horizon.col.action')}</TableHead>
                        {/if}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each jobs as job (job.id)}
                        <TableRow>
                            <TableCell class="horizon-strong">{job.name}</TableCell>
                            <TableCell>{job.queue}</TableCell>
                            <TableCell><Badge variant={statusVariant(job.status)}>{job.status}</Badge></TableCell>
                            <TableCell class="horizon-muted">{job.time ?? '—'}</TableCell>
                            {#if retryable}
                                <TableCell class="horizon-end">
                                    <Button
                                        variant="outline"
                                        size="icon-sm"
                                        aria-label={t('horizon.retry')}
                                        disabled={retrying === job.id}
                                        onclick={() => void retry(job)}
                                    >
                                        <Icon name={retrying === job.id ? 'tabler:loader-2' : 'tabler:refresh-dot'} class={[{ 'animate-spin': retrying === job.id }]} />
                                    </Button>
                                </TableCell>
                            {/if}
                        </TableRow>
                    {/each}
                </TableBody>
            </Table>
        {/if}
    </CardContent>
</Card>
