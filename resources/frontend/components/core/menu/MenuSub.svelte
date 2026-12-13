<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { onDestroy } from 'svelte';
    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import { getMenuContext, setMenuContext, setMenuSubContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's MenuSub: a menu level of its own (open state, popper) inside its parent's content.
     * It is only open while its parent is.
     */
    interface Props {
        open: boolean;
        onOpenChange: (open: boolean) => void;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { open, onOpenChange, children }: Props = $props();

    /**
     * define injection
     */
    const parent = getMenuContext();

    /**
     * define initialization
     */
    const popper = usePopper();

    /**
     * define variable
     */
    const id = $props.id();
    let trigger = $state.raw<HTMLElement | null>(null);
    let content = $state.raw<HTMLElement | null>(null);
    const isOpen = $derived(open && parent.open);

    /**
     * define injection
     */
    setMenuContext({
        get open() {
            return isOpen;
        },
        popper,
        get content() {
            return content;
        },
        set content(node) {
            content = node;
        },
        setOpen: (next) => onOpenChange(next),
    });

    setMenuSubContext({
        contentId: `${id}-content`,
        triggerId: `${id}-trigger`,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
    });

    /**
     * like Radix, a submenu that goes away (its parent content closed) reports itself closed
     */
    onDestroy(() => {
        if (open) onOpenChange(false);
    });
</script>

{@render children?.()}
