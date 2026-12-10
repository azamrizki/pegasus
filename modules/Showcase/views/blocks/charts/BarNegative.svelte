<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { monthName } from './parts/data';

    import { BarChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     */
    const rows = [
        { month: '2024-01', visitors: 186 },
        { month: '2024-02', visitors: 205 },
        { month: '2024-03', visitors: -207 },
        { month: '2024-04', visitors: 173 },
        { month: '2024-05', visitors: -209 },
        { month: '2024-06', visitors: 214 },
    ];
    const series = $derived([{ key: 'visitors', label: t('showcase.blocks.series.visitors') }]);
</script>

<BarChart data={rows} x="month" {series} negative labels xAxis={false} tooltip={{ hideLabel: true, hideIndicator: true }} xFormat={monthName(locale)} />
