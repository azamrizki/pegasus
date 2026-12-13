<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { BROWSER_VISITORS, browserSeries } from './parts/data';

    import { RadialChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const series = $derived(browserSeries(t('showcase.blocks.series.other')));
</script>

<RadialChart data={BROWSER_VISITORS} value="visitors" name="browser" {series} labels grid startAngle={-90} endAngle={380} tooltip={{ hideLabel: true }} />
