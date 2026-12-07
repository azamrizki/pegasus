<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { Dialog } from '@/frontend/components/ui/dialog';

    /**
     * define types
     *
     * shadcn's Sheet is Radix's Dialog.Root.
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
</script>

<Dialog bind:open {onOpenChange} {modal}>
    {@render children?.()}
</Dialog>
