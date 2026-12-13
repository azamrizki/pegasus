<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { setDialogContext } from '@/frontend/lib/ui/dialog/context';

    /**
     * define types
     *
     * Like Radix's Dialog.Root, the root renders no element of its own.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        modal?: boolean;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { defaultOpen = false, open = $bindable(defaultOpen), onOpenChange, modal = true, children }: Props = $props();

    /**
     * define variable
     */
    const id = $props.id();
    let trigger = $state.raw<HTMLElement | null>(null);

    /**
     * define injection
     */
    setDialogContext({
        get open() {
            return open;
        },
        get modal() {
            return modal;
        },
        contentId: `${id}-content`,
        titleId: `${id}-title`,
        descriptionId: `${id}-description`,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        setOpen: (next) => {
            if (next === open) return;
            open = next;
            onOpenChange?.(next);
        },
    });
</script>

{@render children?.()}
