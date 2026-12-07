/**
 * define import
 */
import type { TooltipPayloadEntry } from '@/frontend/components/core/chart';
import type { IconName } from '@/frontend/components/ui/icon';
import type { Component } from 'svelte';

/**
 * define types
 *
 * One entry per series key: its label, an optional icon (a component, or an icon name for <Icon>), and a
 * color (or one color per theme).
 * The colors become `--color-<key>` on the chart container.
 */
export type ChartConfig = Record<
    string,
    {
        label?: string;
        icon?: Component | IconName;
    } & ({ color?: string; theme?: never } | { color?: never; theme: Record<'light' | 'dark', string> })
>;

/** what a ChartTooltipContent `formatter` snippet receives */
export interface ChartTooltipFormatterProps {
    value: unknown;
    name: unknown;
    item: TooltipPayloadEntry;
    index: number;
    payload: unknown;
}
