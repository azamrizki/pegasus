<script lang="ts">
    /**
     * define import
     */
    import type { NavItem } from './data';

    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        items: NavItem[];
    }

    /**
     * define props
     */
    let { items }: Props = $props();
</script>

<SidebarMenu>
    {#each items as item (item.title)}
        <SidebarMenuItem>
            <SidebarMenuButton isActive={item.isActive}>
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
