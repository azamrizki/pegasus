<script lang="ts">
    /**
     * define import
     */
    import type { ChartSeries } from '@/frontend/components/chart';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { MONTHLY_VISITORS, monthName } from './parts/data';

    import { AreaChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     */
    const series = $derived<ChartSeries[]>([
        { key: 'mobile', label: t('showcase.blocks.series.mobile'), icon: 'tabler:device-mobile' },
        { key: 'desktop', label: t('showcase.blocks.series.desktop'), icon: 'tabler:device-desktop' },
    ]);
</script>

<AreaChart data={MONTHLY_VISITORS} x="month" {series} gradient stacked legend xFormat={monthName(locale)} tooltip={{ labelFormat: monthName(locale, 'long') }} />
