/**
 * Chart primitives: a hand-written Svelte port of the recharts 3.8 pieces shadcn/ui's chart uses.
 *
 * The DOM matches recharts (same element tree, `recharts-*` classes, attributes and numbers), so the
 * shadcn chart CSS and its examples carry over unchanged. d3-scale and d3-shape do the maths.
 *
 * Architecture
 * - ChartRoot (behind BarChart / LineChart / AreaChart / ComposedChart) creates a `ChartState`
 *   (state.svelte.ts) and puts it in context (context.ts). It is the stand-in for recharts' redux store.
 * - Children register what they are: axes (`addAxis`), graphical items (`addItem`, with their legend
 *   payload and tooltip settings), tooltip and legend settings. Settings are `live()` proxies over a
 *   `$derived`, so the identity is stable and every read stays reactive.
 * - Children register what they draw as snippets: `<ZIndexLayer zIndex>` hands a snippet to the root,
 *   which renders it inside `<g class="recharts-zIndex-layer_N">` (negative layers before the chart
 *   children, positive ones after, like recharts' z-index portals; defaults in util.ts `Z_INDEX`).
 *   Tooltip and legend wrappers go to `addHtmlLayer` and land in the wrapper div before the svg.
 * - Snippets render at the root, so context lookups inside them see the root's context only. Parts
 *   that need their own context (Bar's Cell registry, the LabelList entries, an axis' Label box)
 *   render their `children` in place and capture the context when they initialise.
 * - Everything else is derived on the state: `model` (cartesian.ts: offset, axis scales and ticks,
 *   stacks), the active tooltip index/coordinate/label, `tooltipPayload`, `legendPayload`.
 * - Graphical items compute their geometry from `chart.model` (computeBarRectangles, computeLinePoints,
 *   computeArea) and animate with `ChartAnimation` (animation.svelte.ts): recharts' easing and
 *   durations, the final state at once under prefers-reduced-motion (isAnimationActive="auto").
 *
 * Payload formats (shared with ui/chart and future items)
 * - Tooltip `content` snippets get `TooltipContentProps` (payload rows `TooltipPayloadEntry`).
 * - Legend `content` snippets get `LegendContentProps` (items `LegendPayloadEntry`, sorted by value).
 *
 * Adding polar charts (PieChart/Pie, RadarChart/Radar, RadialBarChart/RadialBar, PolarGrid,
 * PolarAngleAxis, PolarRadiusAxis)
 * - Root: render through ChartRoot with chartName 'PieChart' | 'RadarChart' | 'RadialBarChart' and
 *   layout 'centric' | 'radial'; `isCartesian` is then false, `model` stays undefined and `offset` is
 *   the margin box. Add a polar model (cx, cy, radii, angle/radius axes) next to `model`.
 * - Tooltip: branch `tooltipTicks` / `activePropsAt` on the layout (angle axis ticks, polar
 *   coordinates); item tooltips (Pie) call `chart.setItemHover(index, dataKey, itemId, coordinate)` and
 *   `chart.clearItemHover()` from the sector's pointer events (defaultTooltipEventType 'item').
 * - Items: register with `chart.addItem` (type 'pie' | 'radar' | 'radialBar', legendPayload per
 *   sector for Pie), use `setCellRegistry` for <Cell>, `setLabelListContext` for <LabelList>, and
 *   `setLabelViewBoxContext` with a `PolarViewBox` for a centred <Label> (Label already places
 *   polar boxes, `polarToCartesian` is in util.ts). Cursor needs a Sector branch for layout 'radial'.
 */

/**
 * define export
 */
export { default as ActivePoints } from './ActivePoints.svelte';
export { default as Area } from './Area.svelte';
export { default as AreaChart } from './AreaChart.svelte';
export { default as Bar } from './Bar.svelte';
export { default as BarChart } from './BarChart.svelte';
export { default as CartesianAxis } from './CartesianAxis.svelte';
export { default as CartesianGrid } from './CartesianGrid.svelte';
export { default as Cell } from './Cell.svelte';
export { default as ComposedChart } from './ComposedChart.svelte';
export { default as Cursor } from './Cursor.svelte';
export { default as Curve } from './Curve.svelte';
export { default as DefaultLegendContent } from './DefaultLegendContent.svelte';
export { default as DefaultTooltipContent } from './DefaultTooltipContent.svelte';
export { default as Dot } from './Dot.svelte';
export { default as Label } from './Label.svelte';
export { default as LabelList } from './LabelList.svelte';
export { default as Legend } from './Legend.svelte';
export { default as Line } from './Line.svelte';
export { default as LineChart } from './LineChart.svelte';
export { default as PolarChart } from './PolarChart.svelte';
export { default as PolarRoot } from './PolarRoot.svelte';
export { default as Rectangle } from './Rectangle.svelte';
export { default as ResponsiveContainer } from './ResponsiveContainer.svelte';
export { default as Text } from './Text.svelte';
export { default as Tooltip } from './Tooltip.svelte';
export { default as XAxis } from './XAxis.svelte';
export { default as YAxis } from './YAxis.svelte';
export { default as ZIndexLayer } from './ZIndexLayer.svelte';
export { default as ChartRoot } from './ChartRoot.svelte';
export { ChartState } from '@/frontend/lib/core/chart/state.svelte';
export { ChartAnimation, prefersReducedMotion } from '@/frontend/lib/core/chart/animation.svelte';
export * from '@/frontend/lib/core/chart/context';
export * from '@/frontend/types/components/core/chart';
export {
    getCurvePath,
    getRectanglePath,
    getValueByDataKey,
    polarToCartesian,
    Z_INDEX,
} from '@/frontend/lib/core/chart/util';
export { default as Pie } from './Pie.svelte';
export { default as PieChart } from './PieChart.svelte';
export { default as PolarAngleAxis } from './PolarAngleAxis.svelte';
export { default as PolarGrid } from './PolarGrid.svelte';
export { default as PolarRadiusAxis } from './PolarRadiusAxis.svelte';
export { default as Polygon } from './Polygon.svelte';
export { default as Radar } from './Radar.svelte';
export { default as RadarChart } from './RadarChart.svelte';
export { default as RadialBar } from './RadialBar.svelte';
export { default as RadialBarChart } from './RadialBarChart.svelte';
export { default as Sector } from './Sector.svelte';
export { PolarState, getPolarContext, hasPolarContext } from '@/frontend/lib/core/chart/polarState.svelte';
export { getPolygonPath, getSectorPath } from '@/frontend/lib/core/chart/polar';
export type {
    PieLabelLineProps,
    PieLabelProps,
    PieSectorItem,
    PieSectorShapeProps,
    PolarChartProps,
    PolarTickProps,
    RadarPoint,
    RadarShapeProps,
    RadialBarSectorItem,
    RadialBarShapeProps,
} from '@/frontend/lib/core/chart/polar';
