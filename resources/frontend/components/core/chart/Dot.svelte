<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { SVGAttributes } from 'svelte/elements';

    import { isNumber } from '@/frontend/lib/core/chart/util';

    /**
     * define types
     */
    interface Props extends Omit<SVGAttributes<SVGCircleElement>, 'cx' | 'cy' | 'r'> {
        cx?: number | null;
        cy?: number | null;
        r?: number;
    }

    /**
     * define props
     *
     * recharts' Dot: a circle, drawn only when its center and radius are numbers.
     */
    let { cx, cy, r, class: className, ...rest }: Props = $props();
</script>

{#if isNumber(cx) && isNumber(cy) && isNumber(r)}
    <circle {...rest} class={['recharts-dot', className]} {cx} {cy} {r} />
{/if}
