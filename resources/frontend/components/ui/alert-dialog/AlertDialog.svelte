<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { Dialog } from '@/frontend/components/ui/dialog';

    /**
     * define types
     *
     * Radix's AlertDialog.Root is a Dialog.Root that is always modal.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { defaultOpen = false, open = $bindable(defaultOpen), onOpenChange, children }: Props = $props();
</script>

<Dialog bind:open {onOpenChange} modal>
    {@render children?.()}
</Dialog>
