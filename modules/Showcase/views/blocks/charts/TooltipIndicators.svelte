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
     */
    const series = $derived([
        { key: 'running', label: t('showcase.blocks.series.running') },
        { key: 'swimming', label: t('showcase.blocks.series.swimming') },
    ]);
</script>

<div class="showcase-blocks-chart-trio">
    <BarChart data={DAILY_ACTIVITY} x="date" {series} stacked xFormat={weekdayName(locale)} tooltip={{ indicator: 'dot' }} />
    <BarChart data={DAILY_ACTIVITY} x="date" {series} stacked xFormat={weekdayName(locale)} tooltip={{ indicator: 'line' }} />
    <BarChart data={DAILY_ACTIVITY} x="date" {series} stacked xFormat={weekdayName(locale)} tooltip={{ hideIndicator: true, hideLabel: true }} />
</div>
