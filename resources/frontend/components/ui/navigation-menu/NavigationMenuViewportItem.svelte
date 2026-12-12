<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { NavigationMenuViewportContent } from '@/frontend/lib/ui/navigation-menu/context';

    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import NavigationMenuContentImpl from './NavigationMenuContentImpl.svelte';

    /**
     * define types
     *
     * One content inside the Viewport (Radix's NavigationMenuViewportItem): it stays while it is the active one
     * or while its exit animation (data-motion to-start/to-end) runs. Like on ui.shadcn.com, a content in the
     * viewport carries no data-state of its own (the viewport has it).
     */
    interface Props {
        content: NavigationMenuViewportContent;
        active: boolean;
        onActiveContentChange: (node: HTMLElement) => void;
    }

    /**
     * define props
     */
    let { content, active, onActiveContentChange }: Props = $props();

    /**
     * define initialization
     */
    const presence = usePresence(() => content.forceMount || active);

    /**
     * define variable
     */
    const measure: Attachment<HTMLElement> = (node) => {
        if (active) onActiveContentChange(node);
    };
</script>

{#if presence.isPresent}
    <NavigationMenuContentImpl
        {...content.props}
        item={content.item}
        {...content.handlers}
        data-state={undefined}
        {@attach presence.attach}
        {@attach measure}
    >
        {@render content.children?.()}
    </NavigationMenuContentImpl>
{/if}
