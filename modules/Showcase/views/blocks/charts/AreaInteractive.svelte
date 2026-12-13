<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { DAILY_VISITORS, dayName } from './parts/data';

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
    const ranges = $derived([
        { value: '90d', label: t('dashboard.range90d'), days: 90 },
        { value: '30d', label: t('dashboard.range30d'), days: 30 },
        { value: '7d', label: t('dashboard.range7d'), days: 7 },
    ]);
</script>

<AreaChart data={DAILY_VISITORS} x="date" {series} {ranges} gradient stacked legend height={250} xFormat={dayName(locale)} tooltip={{ labelFormat: dayName(locale) }} />
