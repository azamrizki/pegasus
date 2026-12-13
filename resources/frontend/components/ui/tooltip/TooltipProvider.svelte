<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';

    import { setTooltipProviderContext } from '@/frontend/lib/ui/tooltip/context';
    import { createTooltipProvider } from '@/frontend/lib/ui/tooltip/provider';

    /**
     * define types
     *
     * Like Radix's Tooltip.Provider, it renders no element. shadcn lowers the open delay to 0.
     */
    interface Props {
        delayDuration?: number;
        skipDelayDuration?: number;
        disableHoverableContent?: boolean;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { delayDuration = 0, skipDelayDuration = 300, disableHoverableContent = false, children }: Props = $props();

    /**
     * define injection
     */
    const [provider, cleanup] = createTooltipProvider(() => ({ delayDuration, skipDelayDuration, disableHoverableContent }));
    setTooltipProviderContext(provider);

    onDestroy(cleanup);
</script>

{@render children?.()}
