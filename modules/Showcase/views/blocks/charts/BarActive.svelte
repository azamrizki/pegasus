<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { BROWSER_VISITORS, browserSeries } from './parts/data';

    import { BarChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * A `fill` field colors each bar; the category labels come from the browser series.
     */
    const rows = BROWSER_VISITORS.map((row, index) => ({ ...row, fill: `var(--chart-${index + 1})` }));
    const browsers = $derived(browserSeries(t('showcase.blocks.series.other')));
    const series = $derived([{ key: 'visitors', label: t('showcase.blocks.series.visitors') }]);

    /**
     * the label of a browser key
     */
    function browserLabel(value: unknown): string {
        return browsers.find((browser) => browser.key === value)?.label ?? String(value);
    }
</script>

<BarChart data={rows} x="browser" {series} activeIndex={2} radius={8} xFormat={browserLabel} tooltip={{ hideLabel: true }} />
