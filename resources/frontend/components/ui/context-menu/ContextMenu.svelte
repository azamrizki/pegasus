<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Direction } from '@/frontend/components/ui/direction';

    import { Menu } from '@/frontend/components/core/menu';

    import { setContextMenuContext } from '@/frontend/lib/ui/context-menu/context';

    /**
     * define types
     *
     * Like Radix's ContextMenu.Root, the root renders no element of its own. Modal by default.
     */
    interface Props {
        open?: boolean;
        onOpenChange?: (open: boolean) => void;
        modal?: boolean;
        dir?: Direction;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { open = $bindable(false), onOpenChange, modal = true, dir, children }: Props = $props();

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
    setContextMenuContext({
        get open() {
            return open;
        },
        get modal() {
            return modal;
        },
        setOpen,
    });
</script>

<Menu {open} onOpenChange={setOpen} {modal} {dir}>
    {@render children?.()}
</Menu>
