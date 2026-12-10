<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { MONTHLY_VISITORS, monthName } from './parts/data';

    import { RadarChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     */
    const series = $derived([{ key: 'desktop', label: t('showcase.blocks.series.desktop') }]);
</script>

<RadarChart data={MONTHLY_VISITORS} x="month" {series} grid="circle" radialLines={false} dots xFormat={monthName(locale)} tooltip={{ hideLabel: true }} />
