<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { BROWSER_VISITORS, browserSeries } from './parts/data';

    import { PieChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const series = $derived(browserSeries(t('showcase.blocks.series.other')));
    const total = BROWSER_VISITORS.reduce((sum, row) => sum + row.visitors, 0);
</script>

<PieChart data={BROWSER_VISITORS} value="visitors" name="browser" {series} donut centerValue={total} centerLabel={t('showcase.blocks.series.visitors')} tooltip={{ hideLabel: true }} />
