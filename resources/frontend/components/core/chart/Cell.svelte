<svelte:options namespace="svg" />

<script lang="ts">
    /**
     * define import
     */
    import type { SvgAttributes } from '@/frontend/types/components/core/chart';

    import { onDestroy } from 'svelte';

    import { getCellRegistry } from '@/frontend/lib/core/chart/context';

    /**
     * define props
     *
     * recharts' Cell: per-entry overrides (fill, stroke, ...) for the graphical item around it,
     * matched to the data by position. It draws nothing itself.
     */
    let { ...props }: SvgAttributes = $props();

    /**
     * define injection
     */
    const cells = getCellRegistry();
    onDestroy(
        cells.register({
            get props() {
                return props;
            },
        }),
    );
</script>
