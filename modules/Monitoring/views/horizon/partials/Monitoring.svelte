<script lang="ts">
    /**
     * define import
     */
    import type { HorizonTag } from './types';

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
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let tags = $state.raw<HorizonTag[]>([]);
    let loading = $state(false);

    /**
     * fetch the monitored tags; a failure shows an empty list
     */
    async function load() {
        loading = true;
        try {
            tags = await requestJson<HorizonTag[]>(HorizonController.monitoring.url());
        } catch {
            tags = [];
        } finally {
            loading = false;
        }
    }

    /**
     * load the tags once the tab opens
     */
    onMount(() => {
        void load();
    });
</script>

<Card>
    <CardHeader>
        <CardTitle class="horizon-panel-title">{tags.length} {t('horizon.monitoredTags')}</CardTitle>
        <CardAction>
            <Button variant="outline" size="sm" disabled={loading} onclick={() => void load()}>
                <Icon name="tabler:refresh" class={[{ 'animate-spin': loading }]} />
                {t('horizon.refresh')}
            </Button>
        </CardAction>
    </CardHeader>
    <CardContent>
        {#if !tags.length}
            <Empty>
                <EmptyHeader>
                    <EmptyMedia variant="icon"><Icon name="tabler:tags" /></EmptyMedia>
                    <EmptyDescription>{t('horizon.empty.monitoring')}</EmptyDescription>
                </EmptyHeader>
            </Empty>
        {:else}
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>{t('horizon.col.tag')}</TableHead>
                        <TableHead class="horizon-center">{t('horizon.col.jobs')}</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {#each tags as tag (tag.tag)}
                        <TableRow>
                            <TableCell class="horizon-strong">{tag.tag}</TableCell>
                            <TableCell class="horizon-center">{tag.count}</TableCell>
                        </TableRow>
                    {/each}
                </TableBody>
            </Table>
        {/if}
    </CardContent>
</Card>
