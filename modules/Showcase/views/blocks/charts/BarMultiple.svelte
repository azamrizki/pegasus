<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { MONTHLY_VISITORS, monthName } from './parts/data';

    import { BarChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     */
    const series = $derived([
        { key: 'desktop', label: t('showcase.blocks.series.desktop') },
        { key: 'mobile', label: t('showcase.blocks.series.mobile') },
    ]);
</script>

<BarChart data={MONTHLY_VISITORS} x="month" {series} xFormat={monthName(locale)} tooltip={{ indicator: 'dashed', labelFormat: monthName(locale, 'long') }} />
