<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import { Portal } from '@/frontend/components/core';

    import { observeResize } from '@/frontend/lib/ui/navigation-menu/utils';

    import { getNavigationMenuContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * Rendered in the List's track and moved under the open trigger (translateX/Y + its width/height).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { forceMount = false, ref = $bindable(null), class: className, style, ...rest }: Props = $props();

    /**
     * define injection
     */
    const menu = getNavigationMenuContext();

    /**
     * define variable
     *
     * Like Radix, the indicator stays on the last open trigger while it fades out.
     */
    const isVisible = $derived(Boolean(menu.value));
    const presence = usePresence(() => forceMount || isVisible);
    const isHorizontal = $derived(menu.orientation === 'horizontal');
    let lastTrigger: HTMLElement | null = null;
    const activeTrigger = $derived.by(() => {
        const node = menu.getTriggers().find((trigger) => trigger.value === menu.value)?.node;
        if (node) lastTrigger = node;
        return lastTrigger;
    });
    let position = $state.raw<{ size: number; offset: number } | null>(null);

    const positionStyle = $derived.by(() => {
        if (!position) return '';
        return isHorizontal
            ? `position: absolute; left: 0px; width: ${position.size}px; transform: translateX(${position.offset}px); --radix-navigation-menu-indicator-translate-x: ${position.offset}px;`
            : `position: absolute; top: 0px; height: ${position.size}px; transform: translateY(${position.offset}px); --radix-navigation-menu-indicator-translate-y: ${position.offset}px;`;
    });

    /**
     * measure the active trigger inside the track
     */
    function updatePosition() {
        const trigger = activeTrigger;
        if (!trigger) return;
        position = isHorizontal
            ? { size: trigger.offsetWidth, offset: trigger.offsetLeft }
            : { size: trigger.offsetHeight, offset: trigger.offsetTop };
    }

    /**
     * define effect
     *
     * The trigger and the track are not this component's elements, so their resize observers live in an effect
     * (the measured position is set from the observer callback, never from the effect itself).
     */
    $effect(() => {
        if (!presence.isPresent) return;
        return observeResize([activeTrigger, menu.indicatorTrack], updatePosition);
    });
</script>

{#if presence.isPresent && menu.indicatorTrack}
    <Portal to={menu.indicatorTrack}>
        {#if position}
            <div
                bind:this={ref}
                aria-hidden="true"
                data-state={isVisible ? 'visible' : 'hidden'}
                data-orientation={menu.orientation}
                data-slot="navigation-menu-indicator"
                class={['ui-navigation-menu-indicator', className]}
                style="{positionStyle}{style ?? ''}"
                {...rest}
                {@attach presence.attach}
            >
                <div class="ui-navigation-menu-indicator-arrow"></div>
            </div>
        {/if}
    </Portal>
{/if}
