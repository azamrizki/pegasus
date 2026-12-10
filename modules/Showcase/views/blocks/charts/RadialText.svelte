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
    const rows = [{ browser: 'safari', visitors: 200 }];
    const series = [{ key: 'safari', label: 'Safari', color: 'var(--chart-2)' }];
</script>

<RadialChart data={rows} value="visitors" name="browser" {series} endAngle={250} ring centerValue={200} centerLabel={t('showcase.blocks.series.visitors')} tooltip={false} />
