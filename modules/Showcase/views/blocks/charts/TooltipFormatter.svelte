<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { DAILY_ACTIVITY, weekdayName } from './parts/data';

    import { BarChart } from '@/frontend/components/chart';

    /**
     * define initialization
     */
    const { t, locale } = useI18n();

    /**
     * define variable
     *
     * The values carry their unit; the tooltip title is the full date.
     */
    const series = $derived([
        { key: 'running', label: t('showcase.blocks.series.running') },
        { key: 'swimming', label: t('showcase.blocks.series.swimming') },
    ]);
    const day = new Intl.DateTimeFormat(locale, { dateStyle: 'long', timeZone: 'UTC' });
    const number = new Intl.NumberFormat(locale);

    /**
     * a value in kilocalories
     */
    function kcal(value: number): string {
        return `${number.format(value)} kcal`;
    }

    /**
     * a `Y-m-d` day as a full date
     */
    function fullDate(value: unknown): string {
        return day.format(new Date(`${String(value)}T00:00:00Z`));
    }
</script>

<BarChart data={DAILY_ACTIVITY} x="date" {series} stacked valueFormat={kcal} xFormat={weekdayName(locale)} tooltip={{ labelFormat: fullDate }} />
