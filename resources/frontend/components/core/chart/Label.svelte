<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { CartesianViewBox, LabelContentProps, LabelPosition, PolarViewBox, SvgAttributes, TextAnchor, VerticalAnchor } from '@/frontend/types/components/core/chart';
    import type { Snippet } from 'svelte';

    import { getLabelViewBoxContext, hasLabelViewBoxContext } from '@/frontend/lib/core/chart/context';
    import { getCartesianPosition, isNullish, isNumber, mathSign, polarToCartesian, toSvgAttributes } from '@/frontend/lib/core/chart/util';

    import Text from './Text.svelte';
    import ZIndexLayer from './ZIndexLayer.svelte';

    /**
     * define types
     */
    interface Props extends SvgAttributes {
        /** box to place against; defaults to the enclosing axis (or polar chart) */
        viewBox?: CartesianViewBox | PolarViewBox;
        parentViewBox?: CartesianViewBox | PolarViewBox;
        position?: LabelPosition | { x: number | string; y: number | string } | 'center' | 'centerTop' | 'centerBottom';
        value?: unknown;
        offset?: number;
        angle?: number;
        index?: number;
        formatter?: (label: any) => unknown;
        /** custom render; drawn in place, outside the label layer, like a recharts `content` element */
        content?: Snippet<[LabelContentProps]>;
        textBreakAll?: boolean;
        zIndex?: number;
        class?: string;
    }

    /**
     * define props
     *
     * Defaults are recharts' defaultLabelProps.
     */
    let {
        viewBox: viewBoxProp,
        parentViewBox,
        position = 'middle',
        value,
        offset = 5,
        angle = 0,
        index,
        formatter,
        content,
        textBreakAll = false,
        zIndex = 2000,
        class: className,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const contextViewBox = hasLabelViewBoxContext() ? getLabelViewBoxContext() : undefined;

    /**
     * define variable
     */
    const viewBox = $derived(viewBoxProp ?? contextViewBox?.());
    const label = $derived(typeof formatter === 'function' ? formatter(value) : value);
    const textAnchorProp = $derived(rest.textAnchor as TextAnchor | undefined);

    /** where the text goes (recharts' getCartesianPosition / getAttrsOfPolarLabel) */
    const placement = $derived.by((): { x: number; y: number; textAnchor: TextAnchor; verticalAnchor: VerticalAnchor; width?: number; height?: number } | undefined => {
        if (!viewBox) return undefined;
        if (isPolar(viewBox)) {
            const { cx, cy, innerRadius, outerRadius, startAngle, endAngle } = viewBox;
            const midAngle = (startAngle + endAngle) / 2;
            if (position === 'outside') {
                const point = polarToCartesian(cx, cy, outerRadius + offset, midAngle);
                return { ...point, textAnchor: point.x >= cx ? 'start' : 'end', verticalAnchor: 'middle' };
            }
            if (position === 'center') return { x: cx, y: cy, textAnchor: 'middle', verticalAnchor: 'middle' };
            if (position === 'centerTop') return { x: cx, y: cy, textAnchor: 'middle', verticalAnchor: 'start' };
            if (position === 'centerBottom') return { x: cx, y: cy, textAnchor: 'middle', verticalAnchor: 'end' };
            return { ...polarToCartesian(cx, cy, (innerRadius + outerRadius) / 2, midAngle), textAnchor: 'middle', verticalAnchor: 'middle' };
        }
        const parent = parentViewBox && !isPolar(parentViewBox) ? parentViewBox : undefined;
        const result = getCartesianPosition(viewBox, position as LabelPosition, offset, parent, true);
        return { x: result.x, y: result.y, textAnchor: result.horizontalAnchor, verticalAnchor: result.verticalAnchor, width: result.width, height: result.height };
    });

    /** text along an arc for insideStart / insideEnd / end on a polar box (recharts' renderRadialLabel) */
    const radial = $derived.by(() => {
        if (!isPolar(viewBox) || (position !== 'insideStart' && position !== 'insideEnd' && position !== 'end')) return undefined;
        const { cx, cy, innerRadius, outerRadius, startAngle, endAngle, clockWise } = viewBox;
        const radius = (innerRadius + outerRadius) / 2;
        const deltaAngle = mathSign(endAngle - startAngle) * Math.min(Math.abs(endAngle - startAngle), 360);
        const sign = deltaAngle >= 0 ? 1 : -1;
        let labelAngle = endAngle + sign * offset;
        let direction = !!clockWise;
        if (position === 'insideStart') labelAngle = startAngle + sign * offset;
        else if (position === 'insideEnd') {
            labelAngle = endAngle - sign * offset;
            direction = !clockWise;
        }
        direction = deltaAngle <= 0 ? direction : !direction;
        const start = polarToCartesian(cx, cy, radius, labelAngle);
        const end = polarToCartesian(cx, cy, radius, labelAngle + (direction ? 1 : -1) * 359);
        return `M${start.x},${start.y}\n    A${radius},${radius},0,1,${direction ? 0 : 1},\n    ${end.x},${end.y}`;
    });
    const uid = $props.id();
    const radialId = `recharts-radial-line-${uid}`;

    /**
     * a box is polar when it has a center
     */
    function isPolar(box: CartesianViewBox | PolarViewBox | undefined): box is PolarViewBox {
        return box != null && 'cx' in box && isNumber(box.cx);
    }
</script>

{#if viewBox && !(isNullish(value) && !content)}
    {#if content}
        {@render content({ ...rest, viewBox, value, offset, position: position as LabelPosition, index })}
    {:else if radial}
        <text {...toSvgAttributes(rest)} dominant-baseline="central" class={['recharts-radial-bar-label', className]}>
            <defs><path id={radialId} d={radial} /></defs><textPath href="#{radialId}">{label}</textPath>
        </text>
    {:else if placement}
        <ZIndexLayer {zIndex}>
            <Text
                class={['recharts-label', className].filter(Boolean).join(' ')}
                {...rest}
                x={placement.x}
                y={placement.y}
                width={placement.width ?? (rest.width as number | undefined)}
                height={placement.height ?? (rest.height as number | undefined)}
                verticalAnchor={placement.verticalAnchor}
                textAnchor={textAnchorProp ?? placement.textAnchor}
                breakAll={textBreakAll}
                angle={angle || undefined}
                value={label}
            />
        </ZIndexLayer>
    {/if}
{/if}
