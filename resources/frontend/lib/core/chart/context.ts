/**
 * define import
 */
import type { ChartState } from './state.svelte';
import type { CartesianViewBox, LabelListEntry, PolarViewBox } from '@/frontend/types/components/core/chart';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface CellRegistry {
    /** register one <Cell>; returns the unregister function. Cells are read back in registration order */
    register: (cell: { readonly props: Record<string, unknown> }) => () => void;
}

/**
 * define export
 *
 * - chart: the ChartState of the enclosing BarChart / LineChart / AreaChart / ... root
 * - cells: the graphical item (Bar, later Pie) collecting its <Cell> children
 * - labelList: the entries a <LabelList> inside a graphical item labels (a getter, so it stays reactive)
 * - labelViewBox: the box a bare <Label> is placed against (an axis, later a polar chart's center)
 */
export const [getChartContext, setChartContext, hasChartContext] = createContext<ChartState>();
export const [getCellRegistry, setCellRegistry, hasCellRegistry] = createContext<CellRegistry>();
export const [getLabelListContext, setLabelListContext, hasLabelListContext] =
    createContext<() => LabelListEntry[] | undefined>();
export const [getLabelViewBoxContext, setLabelViewBoxContext, hasLabelViewBoxContext] =
    createContext<() => CartesianViewBox | PolarViewBox | undefined>();

/**
 * size a ResponsiveContainer hands to the chart inside it (a getter, so resizes flow through)
 */
export const [getResponsiveSize, setResponsiveSize, hasResponsiveSize] =
    createContext<() => { width: number; height: number }>();
