<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { Align, Side } from '@/frontend/lib/core/composables/usePopper.svelte';
    import type { Point } from '@/frontend/lib/ui/tooltip/grace';

    import { dismissableLayer } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import { Portal } from '@/frontend/components/core';

    import { getTooltipContext } from '@/frontend/lib/ui/tooltip/context';
    import { getGraceArea, isPointInPolygon } from '@/frontend/lib/ui/tooltip/grace';

    /**
     * define types
     *
     * shadcn's TooltipContent: portal, the Radix content with its arrow, and the visually hidden copy that
     * carries role="tooltip" (the trigger's aria-describedby points at it).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        side?: Side;
        sideOffset?: number;
        align?: Align;
        alignOffset?: number;
        arrowPadding?: number;
        avoidCollisions?: boolean;
        collisionPadding?: number | Partial<Record<Side, number>>;
        sticky?: 'partial' | 'always';
        hideWhenDetached?: boolean;
        forceMount?: boolean;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        side = 'top',
        sideOffset = 0,
        align = 'center',
        alignOffset = 0,
        arrowPadding = 0,
        avoidCollisions = true,
        collisionPadding = 0,
        sticky = 'partial',
        hideWhenDetached = false,
        forceMount = false,
        onEscapeKeyDown,
        onPointerDownOutside,
        'aria-label': ariaLabel,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const tooltip = getTooltipContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || tooltip.open);

    /**
     * define variable
     */
    const style = [
        '--radix-tooltip-content-transform-origin: var(--radix-popper-transform-origin)',
        '--radix-tooltip-content-available-width: var(--radix-popper-available-width)',
        '--radix-tooltip-content-available-height: var(--radix-popper-available-height)',
        '--radix-tooltip-trigger-width: var(--radix-popper-anchor-width)',
        '--radix-tooltip-trigger-height: var(--radix-popper-anchor-height)',
    ].join('; ');

    const visuallyHidden =
        'position: absolute; border: 0px; width: 1px; height: 1px; padding: 0px; margin: -1px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); white-space: nowrap; overflow-wrap: normal;';

    /**
     * Radix's hoverable content: leaving the trigger (or the content) opens a grace polygon towards the other
     * one; the tooltip closes once the pointer leaves that polygon without reaching either element.
     */
    const hoverable: Attachment<HTMLElement> = (content) => {
        const trigger = tooltip.trigger;
        if (tooltip.disableHoverableContent || !trigger) return;
        let graceArea: Point[] | null = null;

        const removeGraceArea = () => {
            if (graceArea) document.removeEventListener('pointermove', trackPointerGrace);
            graceArea = null;
            tooltip.provider.onPointerInTransitChange(false);
        };

        const trackPointerGrace = (event: PointerEvent) => {
            const target = event.target as Node | null;
            const hasEnteredTarget = trigger.contains(target) || content.contains(target);
            if (hasEnteredTarget) removeGraceArea();
            else if (graceArea && !isPointInPolygon({ x: event.clientX, y: event.clientY }, graceArea)) {
                removeGraceArea();
                tooltip.onClose();
            }
        };

        const createGraceArea = (event: PointerEvent, hoverTarget: HTMLElement) => {
            const exit = event.currentTarget as HTMLElement;
            if (!graceArea) document.addEventListener('pointermove', trackPointerGrace);
            graceArea = getGraceArea({ x: event.clientX, y: event.clientY }, exit, hoverTarget);
            tooltip.provider.onPointerInTransitChange(true);
        };

        const handleTriggerLeave = (event: PointerEvent) => createGraceArea(event, content);
        const handleContentLeave = (event: PointerEvent) => createGraceArea(event, trigger);
        trigger.addEventListener('pointerleave', handleTriggerLeave);
        content.addEventListener('pointerleave', handleContentLeave);
        return () => {
            trigger.removeEventListener('pointerleave', handleTriggerLeave);
            content.removeEventListener('pointerleave', handleContentLeave);
            removeGraceArea();
        };
    };

    /**
     * close when another tooltip opens, or when a container of the trigger scrolls
     */
    const closeTriggers: Attachment<HTMLElement> = () => {
        const trigger = tooltip.trigger;
        const onClose = tooltip.onClose;
        const handleOtherOpen = (event: Event) => {
            if ((event as CustomEvent<string>).detail !== tooltip.contentId) onClose();
        };
        const handleScroll = (event: Event) => {
            if (trigger && event.target instanceof Node && event.target.contains(trigger)) onClose();
        };
        document.addEventListener('tooltip.open', handleOtherOpen);
        if (trigger) window.addEventListener('scroll', handleScroll, { capture: true });
        return () => {
            document.removeEventListener('tooltip.open', handleOtherOpen);
            window.removeEventListener('scroll', handleScroll, { capture: true });
        };
    };
</script>

{#if presence.isPresent}
    <Portal>
        <div
            data-radix-popper-content-wrapper=""
            style={tooltip.popper.wrapperStyle}
            {@attach tooltip.popper.floating(() => ({ side, sideOffset, align, alignOffset, arrowPadding, avoidCollisions, collisionPadding, sticky, hideWhenDetached }))}
        >
            <div
                bind:this={ref}
                data-side={tooltip.popper.placedSide}
                data-align={tooltip.popper.placedAlign}
                data-state={tooltip.stateAttribute}
                data-slot="tooltip-content"
                class={['ui-tooltip-content', className]}
                style="{style}; {tooltip.popper.isPositioned ? '' : 'animation: none;'}"
                {...rest}
                {@attach presence.attach}
                {@attach hoverable}
                {@attach closeTriggers}
                {@attach dismissableLayer(() => ({
                    onEscapeKeyDown,
                    onPointerDownOutside,
                    onFocusOutside: (event) => event.preventDefault(),
                    onDismiss: tooltip.onClose,
                }))}
            >
                {@render children?.()}
                <span style={tooltip.popper.arrowStyle} {@attach tooltip.popper.arrow}>
                    <svg class="ui-tooltip-arrow" width="10" height="5" viewBox="0 0 30 10" preserveAspectRatio="none" style="display: block;">
                        <polygon points="0,0 30,0 15,10" />
                    </svg>
                </span>
                <span id={tooltip.contentId} role="tooltip" style={visuallyHidden}>
                    {#if ariaLabel}{ariaLabel}{:else}{@render children?.()}{/if}
                </span>
            </div>
        </div>
    </Portal>
{/if}
