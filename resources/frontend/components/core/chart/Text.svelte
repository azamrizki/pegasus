<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { TextAnchor, VerticalAnchor } from '@/frontend/types/components/core/chart';
    import type { SVGAttributes } from 'svelte/elements';

    import { getStartDy, getStringSize, isNumber, isNumOrStr, isWellBehavedNumber } from '@/frontend/lib/core/chart/util';

    /**
     * define types
     */
    interface Props extends Omit<SVGAttributes<SVGTextElement>, 'x' | 'y' | 'dx' | 'dy' | 'width'> {
        x?: number | string;
        y?: number | string;
        dx?: number;
        dy?: number;
        angle?: number;
        /** wrap words onto lines no wider than this */
        width?: number;
        scaleToFit?: boolean;
        breakAll?: boolean;
        textAnchor?: TextAnchor;
        verticalAnchor?: VerticalAnchor;
        fill?: string;
        /** the text */
        value: unknown;
    }

    /**
     * define props
     */
    let {
        x = 0,
        y = 0,
        dx,
        dy,
        angle = 0,
        width,
        scaleToFit = false,
        breakAll = false,
        textAnchor = 'start',
        verticalAnchor = 'end',
        fill = '#808080',
        value,
        class: className,
        ...rest
    }: Props = $props();

    /**
     * define variable
     */
    const BREAKING_SPACES = /[ \f\n\r\t\v\u2028\u2029]+/;

    /**
     * React-style camelCase props (fontSize, fontWeight) as the svg attributes React would write
     * (font-size, font-weight); event handlers and dashed names pass through unchanged
     */
    const attributes = $derived(
        Object.fromEntries(
            Object.entries(rest).map(([key, value]) => [/^on|-/.test(key) ? key : key.replace(/[A-Z]/g, (m) => `-${m.toLowerCase()}`), value]),
        ),
    );

    /**
     * words split into lines (recharts' getWordsByLines, without maxLines trimming)
     */
    const lines = $derived.by(() => {
        if (value == null) return [] as { words: string[]; width: number | undefined }[];
        const text = String(value);
        if (!(width || scaleToFit) || typeof document === 'undefined') return [{ words: text.split(BREAKING_SPACES), width: undefined }];
        const words = breakAll ? text.split('') : text.split(BREAKING_SPACES);
        const spaceWidth = breakAll ? 0 : getStringSize(' ').width;
        const result: { words: string[]; width: number }[] = [];
        for (const word of words) {
            const wordWidth = getStringSize(word).width;
            const current = result[result.length - 1];
            if (current && (width == null || scaleToFit || current.width + wordWidth + spaceWidth < Number(width))) {
                current.words.push(word);
                current.width += wordWidth + spaceWidth;
            } else {
                result.push({ words: [word], width: wordWidth });
            }
        }
        return result;
    });
    const px = $derived(Number(x) + (isNumber(dx) ? dx : 0));
    const py = $derived(Number(y) + (isNumber(dy) ? dy : 0));
    const valid = $derived(isNumOrStr(x) && isNumOrStr(y) && lines.length > 0 && isWellBehavedNumber(px) && isWellBehavedNumber(py));
    const transform = $derived.by(() => {
        const transforms: string[] = [];
        const first = lines[0];
        if (scaleToFit && first) transforms.push(`scale(${isNumber(width) && isNumber(first.width) ? width / first.width : 1})`);
        if (angle) transforms.push(`rotate(${angle}, ${px}, ${py})`);
        return transforms.length ? transforms.join(' ') : undefined;
    });
</script>

{#if valid}
    <text {...attributes} {width} {transform} x={px} y={py} class={['recharts-text', className]} text-anchor={textAnchor} fill={fill.includes('url') ? '#808080' : fill}>
        {#each lines as line, index (index)}
            <tspan x={px} dy={index === 0 ? getStartDy(verticalAnchor, lines.length) : '1em'}>{line.words.join(breakAll ? '' : ' ')}</tspan>
        {/each}
    </text>
{/if}
