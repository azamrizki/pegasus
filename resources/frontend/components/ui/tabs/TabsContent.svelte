<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { untrack } from 'svelte';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';
    import { getTabsContext } from '@/frontend/lib/ui/tabs/context';

    /**
     * define types
     *
     * `forceMount` keeps the children rendered while the tab is inactive (the panel itself is still hidden).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value: string;
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value, forceMount = false, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const tabs = getTabsContext();

    /**
     * define variable
     *
     * Like Radix, a panel selected on first render skips its entry animation. The flag is a plain variable
     * (read again whenever the selection changes) so clearing it doesn't restart a finished animation.
     */
    const isSelected = $derived(tabs.value === value);
    let mountAnimationPrevented = untrack(() => isSelected);
    const animationDuration = $derived.by(() => {
        void isSelected;
        return mountAnimationPrevented ? '0s' : undefined;
    });

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || isSelected);

    /**
     * let entry animations run from the frame after mount
     */
    function allowAnimation() {
        const frame = requestAnimationFrame(() => (mountAnimationPrevented = false));
        return () => cancelAnimationFrame(frame);
    }
</script>

<div
    bind:this={ref}
    role="tabpanel"
    id={tabs.contentId(value)}
    aria-labelledby={tabs.triggerId(value)}
    tabindex="0"
    hidden={!presence.isPresent}
    data-state={isSelected ? 'active' : 'inactive'}
    data-orientation={tabs.orientation}
    data-slot="tabs-content"
    class={['ui-tabs-content', className]}
    style:animation-duration={animationDuration}
    {...rest}
    {@attach presence.attach}
    {@attach allowAnimation}
>
    {#if presence.isPresent}
        {@render children?.()}
    {/if}
</div>
