<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { SVGAttributes } from 'svelte/elements';

    import { getRectanglePath, isWellBehavedNumber } from '@/frontend/lib/core/chart/util';

    /**
     * define types
     */
    interface Props extends Omit<SVGAttributes<SVGPathElement>, 'x' | 'y' | 'width' | 'height' | 'radius'> {
        x?: number;
        y?: number;
        width?: number;
        height?: number;
        /** corner radius, or [topLeft, topRight, bottomRight, bottomLeft] */
        radius?: number | number[];
    }

    /**
     * define props
     *
     * recharts' Rectangle: a path with optionally rounded corners.
     */
    let { x = 0, y = 0, width = 0, height = 0, radius, class: className, ...rest }: Props = $props();

    /**
     * define variable
     */
    const valid = $derived(isWellBehavedNumber(x) && isWellBehavedNumber(y) && isWellBehavedNumber(width) && isWellBehavedNumber(height) && width !== 0 && height !== 0);
</script>

{#if valid}
    <path {...rest} {x} {y} {width} {height} radius={Array.isArray(radius) ? radius.join(',') : radius} class={['recharts-rectangle', className]} d={getRectanglePath(x, y, width, height, radius)} />
{/if}
