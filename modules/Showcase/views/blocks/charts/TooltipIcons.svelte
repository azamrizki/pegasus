<script lang="ts">
    /**
     * define import
     */
    import type { ChartSeries } from '@/frontend/components/chart';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { DAILY_ACTIVITY, weekdayName } from './parts/data';

    import { BarChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     *
     * A series icon replaces its color marker in the tooltip and the legend.
     */
    const series = $derived<ChartSeries[]>([
        { key: 'running', label: t('showcase.blocks.series.running'), icon: 'footprints' },
        { key: 'swimming', label: t('showcase.blocks.series.swimming'), icon: 'waves-horizontal' },
    ]);
</script>

<BarChart data={DAILY_ACTIVITY} x="date" {series} stacked legend xFormat={weekdayName(locale)} tooltip={{ hideLabel: true }} />
