<script lang="ts">
    /**
     * define import
     */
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
    const series = $derived([
        { key: 'mobile', label: t('showcase.blocks.series.mobile') },
        { key: 'desktop', label: t('showcase.blocks.series.desktop') },
    ]);
</script>

<AreaChart data={MONTHLY_VISITORS} x="month" {series} stacked legend xFormat={monthName(locale)} tooltip={{ labelFormat: monthName(locale, 'long') }} />
