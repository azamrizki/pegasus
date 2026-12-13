<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAnchorAttributes } from 'svelte/elements';

    import { createAttachmentKey } from 'svelte/attachments';

    import { LINK_SELECT, ROOT_CONTENT_DISMISS } from '@/frontend/lib/ui/navigation-menu/utils';

    import { getFocusGroupContext, hasFocusGroupContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * `child` replaces Radix's `asChild` (for a router link): it receives the link's props, whose attachment
     * puts the element in the arrow-key focus group.
     */
    interface Props extends HTMLAnchorAttributes {
        active?: boolean;
        onSelect?: (event: Event) => void;
        ref?: HTMLAnchorElement | null;
        child?: Snippet<[{ props: Record<string, unknown> }]>;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { active, onSelect, ref = $bindable(null), class: className, child, children, onclick, onkeydown, ...rest }: Props =
        $props();

    /**
     * define injection
     */
    const group = hasFocusGroupContext() ? getFocusGroupContext() : null;

    /**
     * define variable
     */
    const track: Attachment<HTMLElement> = (node) => group?.item(node);

    /** one key for the component's lifetime, so the attachment isn't re-run on every state change */
    const trackKey = createAttachmentKey();

    const linkProps = $derived({
        'data-active': active ? '' : undefined,
        'aria-current': active ? 'page' : undefined,
        'data-slot': 'navigation-menu-link',
        ...rest,
        'class': ['ui-navigation-menu-link', className],
        'onclick': handleClick,
        'onkeydown': handleKeydown,
        [trackKey]: track,
    } as HTMLAnchorAttributes);

    /**
     * a click selects the link (onSelect may cancel), then closes the menu unless Meta opens a new tab
     */
    function handleClick(event: MouseEvent & { currentTarget: EventTarget & HTMLAnchorElement }) {
        onclick?.(event);
        const target = event.target as HTMLElement;
        const linkSelect = new CustomEvent(LINK_SELECT, { bubbles: true, cancelable: true });
        target.addEventListener(LINK_SELECT, (selectEvent) => onSelect?.(selectEvent), { once: true });
        target.dispatchEvent(linkSelect);
        if (!linkSelect.defaultPrevented && !event.metaKey) {
            target.dispatchEvent(new CustomEvent(ROOT_CONTENT_DISMISS, { bubbles: true, cancelable: true }));
        }
    }

    /**
     * arrow keys, Home and End move between the links of the group
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLAnchorElement }) {
        onkeydown?.(event);
        if (!event.defaultPrevented) group?.onkeydown(event);
    }
</script>

{#if child}
    {@render child({ props: linkProps as Record<string, unknown> })}
{:else}
    <a bind:this={ref} {...linkProps}>
        {@render children?.()}
    </a>
{/if}
