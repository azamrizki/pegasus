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
</script>

<div class="showcase-blocks-chart-pair">
    <PieChart data={BROWSER_VISITORS} value="visitors" name="browser" {series} labels tooltip={{ hideLabel: true }} />
    <PieChart data={BROWSER_VISITORS} value="visitors" name="browser" {series} labels="inside" tooltip={{ hideLabel: true }} />
</div>
