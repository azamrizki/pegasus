<!--
@component
StatCard — a compact summary card for the row above a data table: title and tinted icon, one large value with an
optional prefix, and a meta line with a delta pill, a note and an extra text on the right. Nothing wraps; the note is
cut with an ellipsis. A number `value` is formatted for the active locale; pass a string to format it yourself.
The pill tone follows `trend` (up: success, down: destructive, flat: warning) unless `deltaTone` is given.

```svelte
<StatGrid>
    <StatCard title={t('wallet.deposits')} value={1250000} prefix="IDR" icon="arrow-down-left" tone="success" delta="12.4%" trend="up" note={t('wallet.vsLastWeek')} extra="342 tx" />
    <StatCard title={t('wallet.pending')} value={18} icon="clock" tone="warning" />
</StatGrid>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { StatTone, StatTrend } from '@/frontend/types/components/page';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Card } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'title' | 'children'> {
        title: string;
        /** a number is formatted with Intl.NumberFormat for the active locale */
        value: string | number;
        /** small label before the value, such as a currency code */
        prefix?: string;
        icon?: IconName;
        /** tints the icon box */
        tone?: StatTone;
        delta?: string;
        trend?: StatTrend;
        /** overrides the pill tone derived from `trend` */
        deltaTone?: StatTone;
        note?: string;
        /** text pushed to the right end of the meta line */
        extra?: string;
        /** custom content below the meta line */
        children?: Snippet;
    }

    /**
     * define props
     */
    let { title, value, prefix, icon, tone = 'neutral', delta, trend, deltaTone, note, extra, class: className, children, ...rest }: Props = $props();

    /**
     * define initialization
     */
    const i18n = useI18n();

    /**
     * define variable
     *
     * The number format follows the app locale (not the runtime's), so the server and the browser render the same
     * text during hydration.
     */
    const TREND_TONES: Record<StatTrend, StatTone> = {
        up: 'success',
        down: 'destructive',
        flat: 'warning',
    };
    const TREND_ARROWS: Record<StatTrend, string> = {
        up: '▲',
        down: '▼',
        flat: '',
    };

    const formatted = $derived(typeof value === 'number' ? new Intl.NumberFormat(i18n.locale).format(value) : value);
    const pillTone = $derived(deltaTone ?? (trend ? TREND_TONES[trend] : 'neutral'));
    const arrow = $derived(trend ? TREND_ARROWS[trend] : '');
    const hasMeta = $derived(Boolean(delta || note || extra));
</script>

<Card class={['stat-card', className]} {...rest}>
    <div class="stat-card-top">
        <span class="stat-card-title">{title}</span>
        {#if icon}
            <span class="stat-card-icon" data-tone={tone}>
                <Icon name={icon} />
            </span>
        {/if}
    </div>
    <div class="stat-card-value">
        {#if prefix}
            <span class="stat-card-prefix">{prefix}</span>
        {/if}
        {formatted}
    </div>
    {#if hasMeta}
        <div class="stat-card-meta">
            {#if delta}
                <span class="stat-card-delta" data-tone={pillTone}>
                    {#if arrow}
                        <span aria-hidden="true">{arrow}</span>
                    {/if}
                    {delta}
                </span>
            {/if}
            {#if note}
                <span class="stat-card-note">{note}</span>
            {/if}
            {#if extra}
                <span class="stat-card-extra">{extra}</span>
            {/if}
        </div>
    {/if}
    {@render children?.()}
</Card>
