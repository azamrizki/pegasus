<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { HorizonPeriods, HorizonStats } from './types';

    import { Card, CardContent, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';
    import { useI18n } from '@/frontend/composables/useI18n';

    /**
     * define types
     */
    interface Props {
        stats: HorizonStats | null;
        periods: HorizonPeriods;
    }

    interface StatCard {
        key: string;
        icon: IconName;
        value: number;
        hint: string | null;
        danger?: boolean;
    }

    /**
     * define props
     */
    let { stats, periods }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const cards = $derived<StatCard[]>([
        { key: 'recent', icon: 'tabler:checks', value: stats?.recentJobs ?? 0, hint: past(periods.recentJobs) },
        { key: 'failed', icon: 'tabler:alert-triangle', value: stats?.failedJobs ?? 0, hint: past(periods.failedJobs), danger: true },
        { key: 'processes', icon: 'tabler:cpu', value: stats?.processes ?? 0, hint: null },
        { key: 'perMinute', icon: 'tabler:bolt', value: stats?.jobsPerMinute ?? 0, hint: null },
    ]);
    const maxWait = $derived(stats?.wait ? `${stats.wait.queue}: ${stats.wait.seconds}s` : '—');

    /**
     * the window a count covers, in the largest whole unit (minutes, hours or days)
     */
    function past(minutes: number): string {
        if (minutes > 0 && minutes % 1440 === 0) return t('horizon.pastDays', { count: minutes / 1440 });
        if (minutes > 0 && minutes % 60 === 0) return t('horizon.pastHours', { count: minutes / 60 });
        return t('horizon.pastMinutes', { count: minutes });
    }
</script>

<div class="horizon-dashboard">
    <div class="horizon-cards">
        {#each cards as card (card.key)}
            <Card>
                <CardContent class="horizon-card-body">
                    <span class="horizon-card-icon"><Icon name={card.icon} /></span>
                    <div>
                        <p class="horizon-card-label">{t(`horizon.card.${card.key}`)}</p>
                        <p class="horizon-card-value" data-danger={card.danger && card.value > 0 ? '' : undefined}>{card.value}</p>
                        {#if card.hint}
                            <p class="horizon-card-hint">{card.hint}</p>
                        {/if}
                    </div>
                </CardContent>
            </Card>
        {/each}
    </div>

    <Card>
        <CardHeader>
            <CardTitle>{t('horizon.queueHealth')}</CardTitle>
        </CardHeader>
        <CardContent class="horizon-meta">
            <div class="horizon-meta-row">
                <span class="horizon-meta-label">{t('horizon.maxWait')}</span>
                <span class="horizon-meta-value">{maxWait}</span>
            </div>
            <div class="horizon-meta-row">
                <span class="horizon-meta-label">{t('horizon.maxThroughput')}</span>
                <span class="horizon-meta-value">{stats?.queueWithMaxThroughput ?? '—'}</span>
            </div>
            <div class="horizon-meta-row">
                <span class="horizon-meta-label">{t('horizon.maxRuntime')}</span>
                <span class="horizon-meta-value">{stats?.queueWithMaxRuntime ?? '—'}</span>
            </div>
        </CardContent>
    </Card>
</div>
