<script lang="ts">
    /**
     * define import
     */
    import type { HorizonWorkload } from './types';

    import { onMount } from 'svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Empty, EmptyDescription, EmptyHeader, EmptyMedia } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { requestJson } from './http';

    import HorizonController from '@/frontend/actions/Modules/Monitoring/Http/Controllers/HorizonController';

    /**
     * define types
     */
    interface Props {
        pollInterval: number;
    }

    /**
     * define props
     */
    let { pollInterval }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let rows = $state.raw<HorizonWorkload[]>([]);
    let loading = $state(false);

    /**
     * fetch the workload of every queue; a failure shows an empty list
     */
    async function load() {
        loading = true;
        try {
            rows = await requestJson<HorizonWorkload[]>(HorizonController.workload.url());
        } catch {
            rows = [];
        } finally {
            loading = false;
        }
    }

    /**
     * poll the workload while the tab is open
     */
    onMount(() => {
        void load();
        const timer = setInterval(() => void load(), pollInterval);

        return () => clearInterval(timer);
    });
</script>

<Card>
    <CardHeader>
        <CardTitle class="horizon-panel-title">{rows.length} {t('horizon.queues')}</CardTitle>
        <CardAction>
            <Button variant="outline" size="sm" disabled={loading} onclick={() => void load()}>
                <Icon name="tabler:refresh" class={[{ 'animate-spin': loading }]} />
                {t('horizon.refresh')}
            </Button>
        </CardAction>
    </CardHeader>
    <CardContent>
        {#if !rows.length}
            <Empty>
                <EmptyHeader>
                    <EmptyMedia variant="icon"><Icon name="tabler:stack-2" /></EmptyMedia>
                    <EmptyDescription>{t('horizon.empty.workload')}</EmptyDescription>
                </EmptyHeader>
            </Empty>
        {:else}
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('horizon.col.queue')}</TableHead>
                        <TableHead class="horizon-center">{t('horizon.col.processes')}</TableHead>
                        <TableHead class="horizon-center">{t('horizon.col.jobs')}</TableHead>
                        <TableHead class="horizon-center">{t('horizon.col.wait')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each rows as row (row.name)}
                        <TableRow>
                            <TableCell class="horizon-strong">{row.name}</TableCell>
                            <TableCell class="horizon-center">{row.processes}</TableCell>
                            <TableCell class="horizon-center">{row.length}</TableCell>
                            <TableCell class="horizon-center">{row.wait}s</TableCell>
                        </TableRow>
                    {/each}
                </TableBody>
            </Table>
        {/if}
    </CardContent>
</Card>
