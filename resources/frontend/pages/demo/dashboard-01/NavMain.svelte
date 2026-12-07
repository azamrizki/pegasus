<script lang="ts">
    /**
     * define import
     */
    import type { NavItem } from './data';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarGroup, SidebarGroupContent, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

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

<SidebarGroup>
    <SidebarGroupContent class="flex flex-col gap-2">
        <SidebarMenu>
            <SidebarMenuItem class="flex items-center gap-2">
                <SidebarMenuButton
                    tooltip="Quick Create"
                    class="min-w-8 bg-primary text-primary-foreground duration-200 ease-linear hover:bg-primary/90 hover:text-primary-foreground active:bg-primary/90 active:text-primary-foreground"
                >
                    <Icon name="tabler:circle-plus-filled" />
                    <span>Quick Create</span>
                </SidebarMenuButton>
                <Button size="icon" class="size-8 group-data-[collapsible=icon]:opacity-0" variant="outline">
                    <Icon name="tabler:mail" />
                    <span class="sr-only">Inbox</span>
                </Button>
            </SidebarMenuItem>
        </SidebarMenu>
        <SidebarMenu>
            {#each items as item (item.title)}
                <SidebarMenuItem>
                    <SidebarMenuButton tooltip={item.title}>
                        <Icon name={item.icon} />
                        <span>{item.title}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            {/each}
        </SidebarMenu>
    </SidebarGroupContent>
</SidebarGroup>
