<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     *
     * `value` null/undefined is Radix's indeterminate state.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value?: number | null;
        max?: number;
        getValueLabel?: (value: number, max: number) => string;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { value = null, max = 100, getValueLabel = defaultLabel, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define variable
     */
    const dataState = $derived(value == null ? 'indeterminate' : value === max ? 'complete' : 'loading');

    /**
     * Radix's default aria-valuetext: the value as a rounded percentage of max
     */
    function defaultLabel(current: number, total: number): string {
        return `${Math.round((current / total) * 100)}%`;
    }
</script>

<div
    bind:this={ref}
    role="progressbar"
    aria-valuemax={max}
    aria-valuemin={0}
    aria-valuenow={value ?? undefined}
    aria-valuetext={value == null ? undefined : getValueLabel(value, max)}
    data-state={dataState}
    data-value={value ?? undefined}
    data-max={max}
    data-slot="progress"
    class={['ui-progress', className]}
    {...rest}
>
    <div data-state={dataState} data-value={value ?? undefined} data-max={max} data-slot="progress-indicator" class="ui-progress-indicator" style:--progress={value || 0}></div>
</div>
