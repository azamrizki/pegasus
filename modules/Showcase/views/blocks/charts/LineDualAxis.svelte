<script lang="ts">
    /**
     * define import
     */
    import type { ChartSeries } from '@/frontend/components/chart';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { monthName } from './parts/data';

    import { LineChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     *
     * Visitors in the hundreds and minutes per visit in single digits: the minutes get their own axis on the right.
     */
    const rows = [
        { month: '2024-01', visitors: 186, minutes: 3.2 },
        { month: '2024-02', visitors: 305, minutes: 4.1 },
        { month: '2024-03', visitors: 237, minutes: 2.8 },
        { month: '2024-04', visitors: 73, minutes: 5.4 },
        { month: '2024-05', visitors: 209, minutes: 4.6 },
        { month: '2024-06', visitors: 214, minutes: 3.9 },
    ];
    const series = $derived<ChartSeries[]>([
        { key: 'visitors', label: t('showcase.blocks.series.visitors') },
        { key: 'minutes', label: t('showcase.blocks.series.minutes'), axis: 'right' },
    ]);
</script>

<LineChart data={rows} x="month" {series} curve="linear" dots yAxis legend xFormat={monthName(locale)} tooltip={{ labelFormat: monthName(locale, 'long') }} />
