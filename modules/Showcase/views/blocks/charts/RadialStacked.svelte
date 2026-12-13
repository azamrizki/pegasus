<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { RadialChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const rows = [{ desktop: 1260, mobile: 570 }];
    const series = $derived([
        { key: 'desktop', label: t('showcase.blocks.series.desktop') },
        { key: 'mobile', label: t('showcase.blocks.series.mobile') },
    ]);
</script>

<RadialChart data={rows} {series} stacked endAngle={180} innerRadius={80} outerRadius={130} cornerRadius={5} centerValue={1830} centerLabel={t('showcase.blocks.series.visitors')} tooltip={{ hideLabel: true }} />
