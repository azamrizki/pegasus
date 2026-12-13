/**
 * define import
 */
import type { PolarAxisSettings, PolarCoordinate, PolarInput, PolarModel, PolarOptions } from './polar';
import type { ChartPointer, ChartState } from './state.svelte';
import type { ChartOffset, DataKey, PolarViewBox, TickItem } from '@/frontend/types/components/core/chart';

import { createContext, untrack } from 'svelte';

import { activePolarProps, computePolar, computePolarOffset } from './polar';

/**
 * Polar side of one chart (PieChart, RadarChart, RadialBarChart): recharts' polarOptions and polarAxis
 * slices plus the polar selectors.
 *
 * PolarRoot creates it inside the ChartRoot and hangs it on `chart.polar`, so the shared ChartState can
 * ask it for the plot offset (margins plus legend), the tooltip ticks and the active index under the
 * pointer. Polar parts read it from the polar context.
 */
export class PolarState {
    readonly #chart: ChartState;
    readonly #options: () => PolarOptions;

    angleAxes = $state.raw<PolarAxisSettings[]>([]);
    radiusAxes = $state.raw<PolarAxisSettings[]>([]);

    constructor(chart: ChartState, options: () => PolarOptions) {
        this.#chart = chart;
        this.#options = options;
    }

    get chart(): ChartState {
        return this.#chart;
    }

    get options(): PolarOptions {
        return this.#options();
    }

    /** plot area: the margins plus the legend box */
    offset: ChartOffset = $derived.by(() => {
        const chart = this.#chart;
        return computePolarOffset(chart.margin, chart.width, chart.height, chart.legendSettings, chart.legendSize);
    });

    input: PolarInput = $derived.by(() => {
        const chart = this.#chart;
        const root = chart.root;
        return {
            chartName: root.chartName,
            layout: root.layout,
            data: chart.data,
            width: chart.width,
            height: chart.height,
            offset: this.offset,
            options: this.options,
            angleAxes: this.angleAxes,
            radiusAxes: this.radiusAxes,
            items: chart.items,
            barCategoryGap: root.barCategoryGap,
            barGap: root.barGap,
            barSize: root.barSize,
            maxBarSize: root.maxBarSize,
            stackOffset: root.stackOffset,
            reverseStackOrder: root.reverseStackOrder,
            tooltipAxisId: chart.tooltipSettings.axisId,
        };
    });

    /** view box, angle and radius axes, tooltip ticks */
    model: PolarModel | undefined = $derived.by(() =>
        this.#chart.width > 0 && this.#chart.height > 0 ? computePolar(this.input) : undefined,
    );

    /** the chart's polar box: what a bare <Label> in a polar chart is placed against */
    viewBox: PolarViewBox | undefined = $derived(this.model?.viewBox);

    tooltipTicks: TickItem[] | undefined = $derived(this.model?.tooltipTicks);

    tooltipAxisDataKey: DataKey | undefined = $derived(this.model?.tooltipAxis?.settings.dataKey);

    /**
     * active index and coordinate under the pointer, when it is inside the polar box
     */
    activePropsAt(pointer: ChartPointer): { activeIndex: string; activeCoordinate: PolarCoordinate } | undefined {
        const model = this.model;
        return model ? activePolarProps(model, this.#chart.layout, pointer) : undefined;
    }

    /**
     * a PolarAngleAxis or PolarRadiusAxis; returns the unregister function
     */
    addAxis(settings: PolarAxisSettings): () => void {
        const list = settings.axisType === 'angleAxis' ? 'angleAxes' : 'radiusAxes';
        untrack(() => (this[list] = [...this[list], settings]));
        return () => untrack(() => (this[list] = this[list].filter((entry) => entry !== settings)));
    }
}

/**
 * define export
 *
 * The PolarState of the enclosing PieChart / RadarChart / RadialBarChart.
 */
export const [getPolarContext, setPolarContext, hasPolarContext] = createContext<PolarState>();
