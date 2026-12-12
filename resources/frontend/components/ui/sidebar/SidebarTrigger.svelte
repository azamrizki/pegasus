<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';

    import { getSidebarContext } from '@/frontend/lib/ui/sidebar/context';

    /**
     * define types
     *
     * shadcn's SidebarTrigger: a ghost icon Button that toggles the sidebar after the consumer's onclick.
     */
    type Props = Omit<ComponentProps<typeof Button>, 'onclick'> & {
        onclick?: (event: MouseEvent) => void;
    };

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, onclick, ...rest }: Props = $props();

    /**
     * define injection
     */
    const sidebar = getSidebarContext();

    /**
     * run the consumer's handler, then toggle
     */
    function handleClick(event: MouseEvent) {
        onclick?.(event);
        sidebar.toggleSidebar();
    }
</script>

<Button
    bind:ref
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    variant="ghost"
    size="icon"
    class={['ui-sidebar-trigger', className]}
    onclick={handleClick}
    {...rest}
>
    <Icon name="panel-left" />
    <span class="sr-only">Toggle Sidebar</span>
</Button>
