<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Separator } from '@/frontend/components/ui/separator';

    /**
     * define types
     *
     * shadcn's SidebarSeparator: a Separator inset from the sidebar's edges.
     */
    type Props = ComponentProps<typeof Separator>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Separator bind:ref data-slot="sidebar-separator" data-sidebar="separator" class={['ui-sidebar-separator', className]} {...rest} />
