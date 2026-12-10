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
     *
     * A gauge: 1,260 of a 2,000 target fills that share of the arc.
     */
    const rows = [{ browser: 'safari', visitors: 1260 }];
    const series = [{ key: 'safari', label: 'Safari', color: 'var(--chart-2)' }];
</script>

<RadialChart data={rows} value="visitors" name="browser" {series} max={2000} ring innerRadius={80} outerRadius={140} centerValue={1260} centerLabel={t('showcase.blocks.series.visitors')} tooltip={false} />
