<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { NavItem } from './data';

    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarGroup, SidebarGroupContent, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props extends ComponentProps<typeof SidebarGroup> {
        items: NavItem[];
    }

    /**
     * define props
     */
    let { items, ...rest }: Props = $props();
</script>

<SidebarGroup {...rest}>
    <SidebarGroupContent>
        <SidebarMenu>
            {#each items as item (item.title)}
                <SidebarMenuItem>
                    <SidebarMenuButton>
                        {#snippet child({ props })}
                            <a href={item.url} {...props}>
                                <Icon name={item.icon} />
                                <span>{item.title}</span>
                            </a>
                        {/snippet}
                    </SidebarMenuButton>
                </SidebarMenuItem>
            {/each}
        </SidebarMenu>
    </SidebarGroupContent>
</SidebarGroup>
