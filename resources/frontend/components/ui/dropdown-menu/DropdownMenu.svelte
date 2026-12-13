<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Direction } from '@/frontend/components/ui/direction';

    import { Menu } from '@/frontend/components/core/menu';

    import { setDropdownMenuContext } from '@/frontend/lib/ui/dropdown-menu/context';

    /**
     * define types
     *
     * Like Radix's DropdownMenu.Root, the root renders no element of its own. Modal by default.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        modal?: boolean;
        dir?: Direction;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultOpen = false,
        open = $bindable(defaultOpen),
        onOpenChange,
        modal = true,
        dir,
        children,
    }: Props = $props();

    /**
     * define variable
     */
    const id = $props.id();
    let trigger = $state.raw<HTMLElement | null>(null);

    /**
     * controllable open state, like Radix's useControllableState
     */
    function setOpen(next: boolean) {
        if (next === open) return;
        open = next;
        onOpenChange?.(next);
    }

    /**
     * define injection
     */
    setDropdownMenuContext({
        get open() {
            return open;
        },
        get modal() {
            return modal;
        },
        triggerId: `${id}-trigger`,
        contentId: `${id}-content`,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        setOpen,
    });
</script>

<Menu {open} onOpenChange={setOpen} {modal} {dir}>
    {@render children?.()}
</Menu>
