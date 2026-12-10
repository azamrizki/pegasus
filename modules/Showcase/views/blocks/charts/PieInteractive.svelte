<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { MONTHLY_VISITORS, monthName } from './parts/data';

    import { PieChart } from '@/frontend/components/chart';
    import { FieldScope, SelectElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     *
     * The chosen month is pulled out of the donut and its value written in the middle.
     */
    const values = $state({ month: '2024-01' });
    const months = $derived(MONTHLY_VISITORS.map((row) => ({ value: row.month, label: monthName(locale, 'long')(row.month) })));
    const series = $derived(months.map((month) => ({ key: month.value, label: month.label })));
    const activeIndex = $derived(MONTHLY_VISITORS.findIndex((row) => row.month === values.month));
    const centerValue = $derived(MONTHLY_VISITORS[activeIndex]?.desktop ?? 0);
</script>

<FieldScope value={values} layout="inline">
    <SelectElement name="month" label={t('showcase.blocks.month')} options={months} />
</FieldScope>
<PieChart data={MONTHLY_VISITORS} value="desktop" name="month" {series} donut {activeIndex} {centerValue} centerLabel={t('showcase.blocks.series.visitors')} tooltip={{ hideLabel: true }} />
