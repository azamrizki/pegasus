<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Direction } from '@/frontend/components/ui/direction';

    import { useDirection } from '@/frontend/components/ui/direction';
    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import { setMenuContext, setMenuRootContext } from '@/frontend/lib/core/menu/context';

    /**
     * define types
     *
     * Radix's Menu.Root: the shared core of DropdownMenu, ContextMenu and Menubar. It renders no element;
     * the wrapper owns the open state and passes it in, like Radix's components do.
     */
    interface Props {
        open: boolean;
        onOpenChange: (open: boolean) => void;
        modal?: boolean;
        dir?: Direction;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { open, onOpenChange, modal = true, dir, children }: Props = $props();

    /**
     * define initialization
     */
    const popper = usePopper();
    const direction = useDirection();

    /**
     * define variable
     */
    let isUsingKeyboard = false;
    let content = $state.raw<HTMLElement | null>(null);

    /**
     * define injection
     */
    setMenuContext({
        get open() {
            return open;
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

    setMenuRootContext({
        get dir() {
            return dir ?? direction.current;
        },
        get modal() {
            return modal;
        },
        get isUsingKeyboard() {
            return isUsingKeyboard;
        },
        onClose: () => onOpenChange(false),
    });

    /**
     * the window losing focus closes an open menu
     */
    function handleWindowBlur() {
        if (open) onOpenChange(false);
    }
</script>

<svelte:window onblur={handleWindowBlur} />
<svelte:document
    onkeydowncapture={() => (isUsingKeyboard = true)}
    onpointerdowncapture={() => (isUsingKeyboard = false)}
    onpointermovecapture={() => (isUsingKeyboard = false)}
/>

{@render children?.()}
