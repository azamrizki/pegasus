/**
 * define import
 */
import type { ChartConfig } from '@/frontend/types/components/ui/chart';

import { createContext } from 'svelte';

/**
 * define export
 *
 * The config of the enclosing ChartContainer, as a getter so updates flow through.
 */
export const [getChartConfig, setChartConfig] = createContext<() => ChartConfig>();

/**
 * config entry for a tooltip or legend item: the key itself, or the string the item (or its data row)
 * holds under that key (shadcn's getPayloadConfigFromPayload)
 */
export function getPayloadConfigFromPayload(
    config: ChartConfig,
    payload: unknown,
    key: string,
): ChartConfig[string] | undefined {
    if (typeof payload !== 'object' || payload === null) return undefined;
    const inner =
        'payload' in payload && typeof payload.payload === 'object' && payload.payload !== null
            ? (payload.payload as Record<string, unknown>)
            : undefined;
    let configLabelKey = key;
    const outer = payload as Record<string, unknown>;
    if (key in outer && typeof outer[key] === 'string') configLabelKey = outer[key];
    else if (inner && key in inner && typeof inner[key] === 'string') configLabelKey = inner[key];
    return configLabelKey in config ? config[configLabelKey] : config[key];
}
