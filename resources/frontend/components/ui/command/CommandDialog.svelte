<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';

    import Command from './Command.svelte';

    /**
     * define types
     *
     * shadcn's CommandDialog: a Dialog with a screen-reader title and a Command filling its content.
     */
    interface Props {
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        modal?: boolean;
        title?: string;
        description?: string;
        showCloseButton?: boolean;
        class?: string;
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
        title = 'Command Palette',
        description = 'Search for a command to run...',
        showCloseButton = true,
        class: className,
        children,
    }: Props = $props();
</script>

<Dialog bind:open {onOpenChange} {modal}>
    <DialogHeader class="sr-only">
        <DialogTitle>{title}</DialogTitle>
        <DialogDescription>{description}</DialogDescription>
    </DialogHeader>
    <DialogContent class={['overflow-hidden p-0', className]} {showCloseButton}>
        <Command class="ui-command-dialog">
            {@render children?.()}
        </Command>
    </DialogContent>
</Dialog>
