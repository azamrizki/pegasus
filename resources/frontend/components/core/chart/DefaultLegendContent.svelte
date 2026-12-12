<script lang="ts">
    /**
     * define import
     */
    import type { LegendContentProps, LegendPayloadEntry } from '@/frontend/types/components/core/chart';

    import { symbol as d3Symbol, symbolCircle, symbolCross, symbolDiamond, symbolSquare, symbolStar, symbolTriangle, symbolWye } from 'd3-shape';

    /**
     * define props
     *
     * recharts' DefaultLegendContent: an icon and the series name per item.
     */
    let { payload, layout, align, iconSize, iconType, inactiveColor, formatter }: LegendContentProps = $props();

    /**
     * define variable
     */
    const SIZE = 32;
    const half = SIZE / 2;
    const sixth = SIZE / 6;
    const third = SIZE / 3;
    const LINE_PATH = `M0,${half}h${third}\n            A${sixth},${sixth},0,1,1,${2 * third},${half}\n            H${SIZE}M${2 * third},${half}\n            A${sixth},${sixth},0,1,1,${third},${half}`;
    const RECT_PATH = `M0,${SIZE / 8}h${SIZE}v${(SIZE * 3) / 4}h${-SIZE}z`;
    const SYMBOLS = { circle: symbolCircle, cross: symbolCross, diamond: symbolDiamond, square: symbolSquare, star: symbolStar, triangle: symbolTriangle, wye: symbolWye };

    /**
     * path of a d3 symbol whose bounding diameter is SIZE (recharts' Symbols with sizeType="diameter")
     */
    function symbolPath(type: string): string {
        const factory = SYMBOLS[type as keyof typeof SYMBOLS] ?? symbolCircle;
        const area: Record<string, number> = {
            cross: (5 * SIZE * SIZE) / 9,
            diamond: (0.5 * SIZE * SIZE) / Math.sqrt(3),
            square: SIZE * SIZE,
            star: SIZE * SIZE * 0.4198,
            triangle: (Math.sqrt(3) * SIZE * SIZE) / 4,
            wye: ((21 - 10 * Math.sqrt(3)) * SIZE * SIZE) / 8,
        };
        return d3Symbol(factory, area[type] ?? (Math.PI * SIZE * SIZE) / 4)() ?? '';
    }

    /**
     * label of one item
     */
    function valueOf(entry: LegendPayloadEntry, index: number): unknown {
        return formatter ? formatter(entry.value, entry, index) : entry.value;
    }
</script>

{#if payload.length}
    <ul class="recharts-default-legend" style="padding: 0px; margin: 0px; text-align: {layout === 'horizontal' ? align : 'left'};">
        {#each payload as entry, i (`legend-item-${i}`)}
            {#if entry.type !== 'none'}
                {@const color = entry.inactive ? inactiveColor : entry.color}
                {@const icon = iconType ?? entry.type}
                <li class={['recharts-legend-item', `legend-item-${i}`, { inactive: entry.inactive }]} style="display: {layout === 'horizontal' ? 'inline-block' : 'block'}; margin-right: 10px;">
                    <svg
                        class="recharts-surface"
                        width={iconSize}
                        height={iconSize}
                        viewBox="0 0 {SIZE} {SIZE}"
                        style="display: inline-block; vertical-align: middle; margin-right: 4px;"
                        aria-label="{valueOf(entry, i)} legend icon"
                    >
                        <title></title>
                        <desc></desc>
                        {#if icon === 'plainline'}
                            <line stroke-width="4" fill="none" stroke={color} x1="0" y1={half} x2={SIZE} y2={half} class="recharts-legend-icon" />
                        {:else if icon === 'line'}
                            <path stroke-width="4" fill="none" stroke={color} d={LINE_PATH} class="recharts-legend-icon" />
                        {:else if icon === 'rect'}
                            <path stroke="none" fill={color} d={RECT_PATH} class="recharts-legend-icon" />
                        {:else if icon !== 'none'}
                            <path fill={color} class="recharts-symbols" transform="translate({half}, {half})" d={symbolPath(icon ?? 'circle')} />
                        {/if}
                    </svg>
                    <span class="recharts-legend-item-text" style="color: {color};">{valueOf(entry, i)}</span>
                </li>
            {/if}
        {/each}
    </ul>
{/if}
