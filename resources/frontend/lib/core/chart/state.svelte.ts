/**
 * define import
 */
import type { CartesianInput, CartesianModel } from './cartesian';
import type { PolarState } from './polarState.svelte';
import type { Snippet } from 'svelte';
import type {
    AxisId,
    CartesianAxisSettings,
    ChartLayout,
    ChartName,
    ChartOffset,
    Coordinate,
    GraphicalItemSettings,
    HtmlLayerEntry,
    LayerEntry,
    LegendPayloadEntry,
    LegendSettings,
    Margin,
    StackOffset,
    TickItem,
    TooltipEntrySettings,
    TooltipInteraction,
    TooltipPayloadEntry,
    TooltipSettings,
} from '@/frontend/types/components/core/chart';

import { untrack } from 'svelte';

import { computeCartesian } from './cartesian';
import { DEFAULT_Z_INDEXES, getValueByDataKey, isWellBehavedNumber, sortBy } from './util';

/**
 * define types
 */
export interface ChartRootProps {
    chartName: ChartName;
    layout: ChartLayout;
    width: number;
    height: number;
    data: unknown[] | undefined;
    margin: Margin | undefined;
    barCategoryGap: number | string;
    barGap: number | string;
    barSize: number | string | undefined;
    maxBarSize: number | undefined;
    stackOffset: StackOffset;
    reverseStackOrder: boolean;
    baseValue: number | 'dataMin' | 'dataMax' | undefined;
    accessibilityLayer: boolean;
    defaultTooltipEventType: 'axis' | 'item';
    validateTooltipEventTypes: ('axis' | 'item')[];
}

/** registries children add themselves to */
type RegistryKey = 'xAxes' | 'yAxes' | 'items' | 'layers' | 'htmlLayers';

/** pointer position relative to the chart wrapper */
export interface ChartPointer {
    relativeX: number;
    relativeY: number;
}

/**
 * define variable
 */
const NO_INTERACTION: TooltipInteraction = {
    active: false,
    index: null,
    dataKey: undefined,
    coordinate: undefined,
    graphicalItemId: undefined,
};
const DEFAULT_MARGIN = { top: 5, right: 5, bottom: 5, left: 5 };
let layerId = 0;

/**
 * Shared state of one chart, the Svelte stand-in for recharts' per-chart redux store.
 *
 * Children register what they are (axes, graphical items, tooltip and legend settings) and what they
 * draw (snippets for a z-index layer); the chart root renders the layers in order. Everything else
 * (plot offset, scales, ticks, tooltip payload) is derived.
 */
export class ChartState {
    readonly clipPathId: string;
    readonly #root: () => ChartRootProps;

    /** the .recharts-wrapper element, for pointer math */
    wrapper: HTMLElement | null = null;

    xAxes = $state.raw<CartesianAxisSettings[]>([]);
    yAxes = $state.raw<CartesianAxisSettings[]>([]);
    items = $state.raw<GraphicalItemSettings[]>([]);
    layers = $state.raw<LayerEntry[]>([]);
    htmlLayers = $state.raw<HtmlLayerEntry[]>([]);
    legendSettings = $state.raw<LegendSettings | null>(null);
    legendSize = $state.raw({ width: 0, height: 0 });
    tooltipSettings = $state.raw<TooltipSettings>({
        shared: undefined,
        trigger: 'hover',
        axisId: 0,
        active: undefined,
        defaultIndex: undefined,
    });

    axisHover = $state.raw<TooltipInteraction>(NO_INTERACTION);
    axisClick = $state.raw<TooltipInteraction>(NO_INTERACTION);
    itemHover = $state.raw<TooltipInteraction>(NO_INTERACTION);
    itemClick = $state.raw<TooltipInteraction>(NO_INTERACTION);
    keyboard = $state.raw<TooltipInteraction>(NO_INTERACTION);

    /** polar charts: the polar side of the state (polarState.svelte.ts), hung here by PolarRoot */
    polar = $state.raw<PolarState | undefined>(undefined);

    constructor(root: () => ChartRootProps, id: string) {
        this.#root = root;
        this.clipPathId = `${id}-clip`;
    }

    /**
     * define root props
     */
    get chartName(): ChartName {
        return this.#root().chartName;
    }

    get layout(): ChartLayout {
        return this.#root().layout;
    }

    get data(): unknown[] {
        return this.#root().data ?? [];
    }

    /** recharts' default margin is 5 all round; a margin prop replaces it, missing sides count as 0 */
    get margin(): Required<Margin> {
        const margin = this.#root().margin;
        if (!margin) return DEFAULT_MARGIN;
        return { top: margin.top ?? 0, right: margin.right ?? 0, bottom: margin.bottom ?? 0, left: margin.left ?? 0 };
    }

    get accessibilityLayer(): boolean {
        return this.#root().accessibilityLayer;
    }

    /** chart size in px, from the width/height props or the enclosing ResponsiveContainer */
    get width(): number {
        return this.#root().width;
    }

    get height(): number {
        return this.#root().height;
    }

    get root(): ChartRootProps {
        return this.#root();
    }

    get isCartesian(): boolean {
        return this.layout === 'horizontal' || this.layout === 'vertical';
    }

    /**
     * define layout
     */
    input: CartesianInput = $derived.by(() => {
        const root = this.#root();
        return {
            chartName: root.chartName,
            layout: root.layout,
            data: root.data ?? [],
            margin: this.margin,
            width: this.width,
            height: this.height,
            xAxes: this.xAxes,
            yAxes: this.yAxes,
            items: this.items,
            legendSettings: this.legendSettings,
            legendSize: this.legendSize,
            barCategoryGap: root.barCategoryGap,
            barGap: root.barGap,
            barSize: root.barSize,
            maxBarSize: root.maxBarSize,
            stackOffset: root.stackOffset,
            reverseStackOrder: root.reverseStackOrder,
            tooltipAxisId: this.tooltipSettings.axisId,
        };
    });

    /** cartesian layout: offset, axes, scales, ticks, stacks */
    model: CartesianModel | undefined = $derived(
        this.isCartesian && this.width > 0 && this.height > 0 ? computeCartesian(this.input) : undefined,
    );

    /** plot area inside margins, axes and legend */
    offset: ChartOffset = $derived.by(() => {
        if (this.model) return this.model.offset;
        if (this.polar) return this.polar.offset;
        const m = this.margin;
        const width = Math.max(this.width - m.left - m.right, 0);
        const height = Math.max(this.height - m.top - m.bottom, 0);
        return { ...m, brushBottom: m.bottom, width, height };
    });

    /** every z-index layer drawn, negative ones before the chart children, positive ones after */
    zIndexes: number[] = $derived(
        [...new Set([...DEFAULT_Z_INDEXES, ...this.layers.map((entry) => entry.zIndex)])]
            .filter((z) => z !== 0)
            .sort((a, b) => a - b),
    );

    /**
     * define tooltip
     */
    tooltipEventType: 'axis' | 'item' = $derived.by(() => {
        const { shared } = this.tooltipSettings;
        const { defaultTooltipEventType, validateTooltipEventTypes } = this.#root();
        if (shared == null) return defaultTooltipEventType;
        const type = shared ? 'axis' : 'item';
        return validateTooltipEventTypes.includes(type) ? type : defaultTooltipEventType;
    });

    /** ticks of the axis the tooltip snaps to (cartesian charts; polar charts extend this) */
    tooltipTicks: TickItem[] | undefined = $derived(this.model?.tooltipTicks ?? this.polar?.tooltipTicks);

    /** the interaction that drives the tooltip (recharts' combineTooltipInteractionState) */
    interaction: TooltipInteraction = $derived.by(() => {
        const { trigger, defaultIndex, active } = this.tooltipSettings;
        const chosen =
            this.tooltipEventType === 'axis'
                ? trigger === 'click'
                    ? this.axisClick
                    : this.axisHover
                : trigger === 'click'
                  ? this.itemClick
                  : this.itemHover;
        if (chosen.active) return chosen;
        if (this.keyboard.active) return this.keyboard;
        if (chosen.index != null) {
            if (active === true) return { ...chosen, active: true };
        } else if (defaultIndex != null) {
            return {
                active: true,
                coordinate: undefined,
                dataKey: undefined,
                index: defaultIndex,
                graphicalItemId: undefined,
            };
        }
        return { ...NO_INTERACTION, coordinate: chosen.coordinate };
    });

    /** the active data index, clamped to the data (recharts' combineActiveTooltipIndex) */
    activeIndex: string | null = $derived.by(() => {
        const desired = this.interaction.index;
        if (desired == null) return null;
        const n = Number(desired);
        if (!isWellBehavedNumber(n)) return desired;
        const data = this.data;
        const clamped = Math.max(0, Math.min(n, data.length > 0 ? data.length - 1 : Infinity));
        const entry = data[clamped];
        const axis = this.model?.tooltipAxis;
        const domain = axis?.domain;
        if (
            entry != null &&
            axis?.settings.dataKey != null &&
            Array.isArray(domain) &&
            domain.length === 2 &&
            isWellBehavedNumber(domain[0]) &&
            isWellBehavedNumber(domain[1])
        ) {
            const value = Number(getValueByDataKey(entry, axis.settings.dataKey));
            if (
                Number.isFinite(value) &&
                (value < Math.min(domain[0], domain[1]) || value > Math.max(domain[0], domain[1]))
            )
                return null;
        }
        return String(clamped);
    });

    isTooltipActive: boolean = $derived(this.interaction.active && this.activeIndex != null);

    /** the category value under the tooltip */
    activeLabel: unknown = $derived.by(() => {
        const n = Number(this.activeIndex);
        if (this.activeIndex == null || Number.isNaN(n) || n < 0) return undefined;
        return this.tooltipTicks?.[n]?.value;
    });

    /** tooltip settings of every graphical item, in registration order */
    tooltipConfigurations: TooltipEntrySettings[] = $derived.by(() => {
        const all = this.items.map((item) => item.tooltip);
        if (this.tooltipEventType === 'axis') return all;
        if (!all.length) return [];
        const { trigger, defaultIndex } = this.tooltipSettings;
        const id = (trigger === 'click' ? this.itemClick : this.itemHover).graphicalItemId;
        if (id == null && defaultIndex != null) return all.slice(0, 1);
        return all.filter((config) => config.settings.graphicalItemId === id);
    });

    /** where the tooltip points (recharts' selectActiveCoordinate) */
    activeCoordinate: Coordinate | undefined = $derived.by(() => {
        if (this.interaction.coordinate) return this.interaction.coordinate;
        const { defaultIndex } = this.tooltipSettings;
        if (defaultIndex == null) return undefined;
        const position = this.tooltipConfigurations[0]?.getPosition(defaultIndex);
        if (position != null) return position;
        const tick = this.tooltipTicks?.[Number(defaultIndex)];
        if (!tick) return undefined;
        if (this.layout === 'horizontal') return { x: tick.coordinate, y: (this.offset.top + this.height) / 2 };
        return { x: (this.offset.left + this.width) / 2, y: tick.coordinate };
    });

    /** tooltip rows for the active index (recharts' combineTooltipPayload) */
    tooltipPayload: TooltipPayloadEntry[] | undefined = $derived.by(() => {
        const activeIndex = this.activeIndex;
        if (activeIndex == null) return undefined;
        const axisDataKey = this.model?.tooltipAxis?.settings.dataKey ?? this.polar?.tooltipAxisDataKey;
        const result: TooltipPayloadEntry[] = [];
        for (const { dataDefinedOnItem, settings } of this.tooltipConfigurations) {
            const data = dataDefinedOnItem ?? this.data;
            const finalDataKey = settings.dataKey ?? axisDataKey;
            let payload: unknown;
            if (
                axisDataKey != null &&
                Array.isArray(data) &&
                !Array.isArray(data[0]) &&
                this.tooltipEventType === 'axis'
            ) {
                payload = data.find((entry) => getValueByDataKey(entry, axisDataKey) === this.activeLabel);
            } else {
                payload = Array.isArray(data) ? data[Number(activeIndex)] : undefined;
            }
            if (Array.isArray(payload)) {
                for (const item of payload) {
                    result.push({
                        ...settings,
                        name: item?.name == null ? undefined : String(item.name),
                        unit: item?.unit,
                        color: item?.color ?? settings.color,
                        fill: item?.fill ?? settings.fill,
                        dataKey: item?.dataKey,
                        payload: item?.payload,
                        value: getValueByDataKey(item?.payload, item?.dataKey),
                    });
                }
            } else {
                result.push({
                    ...settings,
                    dataKey: finalDataKey,
                    payload,
                    value: getValueByDataKey(payload, finalDataKey),
                    name: getValueByDataKey(payload, settings.nameKey) ?? settings.name,
                });
            }
        }
        return result;
    });

    /** data entries the tooltip shows, for activeDot and activeBar */
    activeDataPoints: unknown[] | undefined = $derived.by(() => {
        if (!this.isTooltipActive || !this.tooltipPayload) return undefined;
        return Array.from(new Set(this.tooltipPayload.map((entry) => entry.payload).filter((p) => p != null)));
    });

    /** the dataKey of a hovered item (item tooltips) */
    activeDataKey = $derived(this.interaction.dataKey);

    /**
     * define legend
     */
    legendPayload: LegendPayloadEntry[] = $derived.by(() => {
        const flat = this.items.flatMap((item) => item.legendPayload);
        const sorter = this.legendSettings?.itemSorter;
        if (!sorter) return flat;
        if (typeof sorter === 'function') return sortBy(flat, sorter);
        return sortBy(flat, (entry) => entry[sorter as 'value']);
    });

    /**
     * define registration
     *
     * Each method adds a getter-backed entry and returns the matching unregister function. Children call
     * them while they initialise, which may happen inside a block effect of the chart, so the write is
     * untracked (it is intentional, not a derived side effect).
     */
    #add<K extends RegistryKey>(list: K, entry: ChartState[K][number]): () => void {
        const write = (next: ChartState[K]) => untrack(() => ((this[list] as ChartState[K]) = next));
        write([...this[list], entry] as ChartState[K]);
        return () => write(this[list].filter((item) => item !== entry) as ChartState[K]);
    }

    /** an XAxis or YAxis */
    addAxis(settings: CartesianAxisSettings): () => void {
        return this.#add(settings.axisType === 'xAxis' ? 'xAxes' : 'yAxes', settings);
    }

    /** a Bar, Line, Area (or a polar item) */
    addItem(item: GraphicalItemSettings): () => void {
        return this.#add('items', item);
    }

    /** a snippet drawn in the z-index layer `zIndex()` */
    addLayer(zIndex: () => number, snippet: () => Snippet): () => void {
        const id = ++layerId;
        return this.#add('layers', {
            id,
            get zIndex() {
                return zIndex();
            },
            get snippet() {
                return snippet();
            },
        });
    }

    /** a snippet drawn in the wrapper div before the svg (tooltip, legend) */
    addHtmlLayer(slot: 'tooltip' | 'legend', snippet: () => Snippet): () => void {
        const id = ++layerId;
        return this.#add('htmlLayers', {
            id,
            slot,
            get snippet() {
                return snippet();
            },
        });
    }

    /**
     * define pointer
     */
    /**
     * pointer position relative to the wrapper (recharts' getRelativeCoordinate)
     */
    pointerOf(event: { clientX: number; clientY: number }): ChartPointer | undefined {
        const element = this.wrapper;
        if (!element) return undefined;
        const rect = element.getBoundingClientRect();
        const scaleX = element.offsetWidth > 0 ? rect.width / element.offsetWidth : 1;
        const scaleY = element.offsetHeight > 0 ? rect.height / element.offsetHeight : 1;
        return {
            relativeX: Math.round((event.clientX - rect.left) / scaleX),
            relativeY: Math.round((event.clientY - rect.top) / scaleY),
        };
    }

    /**
     * active index and coordinate under the pointer (recharts' combineActiveCartesianProps)
     */
    activePropsAt(pointer: ChartPointer): { activeIndex: string; activeCoordinate: Coordinate } | undefined {
        if (!this.isCartesian) return this.polar?.activePropsAt(pointer);
        const ticks = this.tooltipTicks;
        const axis = this.model?.tooltipAxis;
        if (!this.isCartesian || !ticks || !axis?.range) return undefined;
        const { offset } = this;
        const { relativeX: x, relativeY: y } = pointer;
        if (x < offset.left || x > offset.left + offset.width || y < offset.top || y > offset.top + offset.height)
            return undefined;
        const position = this.layout === 'horizontal' ? x : y;
        const ordered = sortBy(ticks, (tick) => tick.coordinate);
        const index = activeTickIndex(position, ordered);
        const entry = ticks.find((tick) => tick.index === index);
        let coordinate = { x: 0, y: 0 };
        if (entry) coordinate = this.layout === 'horizontal' ? { x: entry.coordinate, y } : { x, y: entry.coordinate };
        return { activeIndex: String(index), activeCoordinate: coordinate };
    }

    /**
     * mouse moved over the wrapper: update the axis hover interaction
     */
    handleMouseMove(event: MouseEvent | Touch): void {
        const pointer = this.pointerOf(event);
        if (!pointer || this.tooltipEventType !== 'axis') return;
        const props = this.activePropsAt(pointer);
        if (props) {
            this.keyboard = { ...this.keyboard, active: false };
            this.axisHover = {
                active: true,
                index: props.activeIndex,
                dataKey: undefined,
                coordinate: props.activeCoordinate,
                graphicalItemId: undefined,
            };
        } else {
            this.handleMouseLeave();
        }
    }

    /**
     * mouse left the chart: hide, but keep the last index and coordinate
     */
    handleMouseLeave(): void {
        if (this.axisHover.active) this.axisHover = { ...this.axisHover, active: false };
        if (this.itemHover.active) this.itemHover = { ...this.itemHover, active: false };
    }

    /**
     * click on the chart (trigger="click" tooltips)
     */
    handleClick(event: MouseEvent): void {
        const pointer = this.pointerOf(event);
        if (!pointer) return;
        const props = this.activePropsAt(pointer);
        if (props) {
            this.keyboard = { ...this.keyboard, active: false };
            this.axisClick = {
                active: true,
                index: props.activeIndex,
                dataKey: undefined,
                coordinate: props.activeCoordinate,
                graphicalItemId: undefined,
            };
        }
    }

    /**
     * hover over one graphical item (item tooltips: pie sectors, scatter points)
     */
    setItemHover(index: string, dataKey: unknown, graphicalItemId: string, coordinate: Coordinate | undefined): void {
        this.keyboard = { ...this.keyboard, active: false };
        this.itemHover = {
            active: true,
            index,
            dataKey: dataKey as TooltipInteraction['dataKey'],
            coordinate,
            graphicalItemId,
        };
    }

    /**
     * pointer left a graphical item
     */
    clearItemHover(): void {
        if (this.itemHover.active) this.itemHover = { ...this.itemHover, active: false };
    }

    /**
     * coordinate for a tooltip opened by index (keyboard, defaultIndex)
     */
    coordinateForIndex(index: string): Coordinate | undefined {
        const position = this.items[0]?.tooltip.getPosition(index);
        if (position != null) return position;
        const tick = this.tooltipTicks?.[Number(index)];
        if (!tick) return undefined;
        if (this.layout === 'horizontal') return { x: tick.coordinate, y: (this.offset.top + this.height) / 2 };
        return { x: (this.offset.left + this.width) / 2, y: tick.coordinate };
    }

    /**
     * focus on the chart: show the tooltip at the first index (accessibilityLayer)
     */
    handleFocus(): void {
        if (!this.accessibilityLayer || this.keyboard.active || this.keyboard.index != null) return;
        this.keyboard = { ...NO_INTERACTION, active: true, index: '0', coordinate: this.coordinateForIndex('0') };
    }

    /**
     * blur: hide the keyboard tooltip
     */
    handleBlur(): void {
        if (this.accessibilityLayer && this.keyboard.active) this.keyboard = { ...this.keyboard, active: false };
    }

    /**
     * arrow keys move the keyboard tooltip, Enter toggles it
     */
    handleKeyDown(event: KeyboardEvent): void {
        if (!this.accessibilityLayer) return;
        const { key } = event;
        if (key !== 'ArrowRight' && key !== 'ArrowLeft' && key !== 'Enter') return;
        const current =
            this.keyboard.index == null ? -1 : Math.min(Number(this.keyboard.index), Math.max(this.data.length - 1, 0));
        if (!Number.isFinite(current) || current < 0) return;
        if (key === 'Enter') {
            this.keyboard = {
                ...this.keyboard,
                active: !this.keyboard.active,
                coordinate: this.coordinateForIndex(String(this.keyboard.index)),
            };
            return;
        }
        const reversed =
            this.layout === 'horizontal'
                ? this.xAxes.some((axis) => axis.reversed)
                : this.yAxes.some((axis) => axis.reversed);
        const next = current + (key === 'ArrowRight' ? 1 : -1) * (reversed ? -1 : 1);
        if (!this.tooltipTicks || next >= this.tooltipTicks.length || next < 0) return;
        this.keyboard = {
            ...NO_INTERACTION,
            active: true,
            index: String(next),
            coordinate: this.coordinateForIndex(String(next)),
        };
    }

    /**
     * axis settings by id, for components drawn against an axis
     */
    xAxis(id: AxisId) {
        return this.model?.xAxes.get(id);
    }

    yAxis(id: AxisId) {
        return this.model?.yAxes.get(id);
    }
}

/**
 * index of the tick closest to `coordinate` along one direction (recharts' calculateActiveTickIndex)
 */
function activeTickIndex(coordinate: number, ticks: TickItem[]): number {
    const len = ticks.length;
    if (len <= 1) return 0;
    for (let i = 0; i < len; i++) {
        const curr = ticks[i];
        const next = ticks[i + 1];
        const prev = ticks[i - 1];
        if (i === 0 && next != null && coordinate <= (curr.coordinate + next.coordinate) / 2) return curr.index;
        if (i === len - 1 && prev != null && coordinate > (curr.coordinate + prev.coordinate) / 2) return curr.index;
        if (
            i > 0 &&
            i < len - 1 &&
            prev != null &&
            next != null &&
            coordinate > (curr.coordinate + prev.coordinate) / 2 &&
            coordinate <= (curr.coordinate + next.coordinate) / 2
        ) {
            return curr.index;
        }
    }
    return -1;
}
