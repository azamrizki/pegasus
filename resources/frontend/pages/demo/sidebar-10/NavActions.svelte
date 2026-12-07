<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';

    import { onMount } from 'svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Popover, PopoverContent, PopoverTrigger } from '@/frontend/components/ui/popover';
    import { Sidebar, SidebarContent, SidebarGroup, SidebarGroupContent, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Action {
        label: string;
        icon: IconName;
    }

    /**
     * define variable
     *
     * The popover's action groups.
     */
    const data: Action[][] = [
        [
            {
                label: 'Customize Page',
                icon: 'settings-2',
            },
            {
                label: 'Turn into wiki',
                icon: 'file-text',
            },
        ],
        [
            {
                label: 'Copy Link',
                icon: 'link',
            },
            {
                label: 'Duplicate',
                icon: 'copy',
            },
            {
                label: 'Move to',
                icon: 'corner-up-right',
            },
            {
                label: 'Move to Trash',
                icon: 'trash-2',
            },
        ],
        [
            {
                label: 'Undo',
                icon: 'corner-up-left',
            },
            {
                label: 'View analytics',
                icon: 'chart-line',
            },
            {
                label: 'Version History',
                icon: 'gallery-vertical-end',
            },
            {
                label: 'Show delete pages',
                icon: 'trash',
            },
            {
                label: 'Notifications',
                icon: 'bell',
            },
        ],
        [
            {
                label: 'Import',
                icon: 'arrow-up',
            },
            {
                label: 'Export',
                icon: 'arrow-down',
            },
        ],
    ];

    let isOpen = $state(false);

    /**
     * open the popover once mounted, as shadcn's block does in its effect
     */
    onMount(() => {
        isOpen = true;
    });
</script>

<div class="flex items-center gap-2 text-sm">
    <div class="hidden font-medium text-muted-foreground md:inline-block">Edit Oct 08</div>
    <Button variant="ghost" size="icon" class="h-7 w-7">
        <Icon name="star" />
    </Button>
    <Popover bind:open={isOpen}>
        <PopoverTrigger>
            {#snippet child({ props })}
                <Button {...props} variant="ghost" size="icon" class="h-7 w-7 data-[state=open]:bg-accent">
                    <Icon name="ellipsis" />
                </Button>
            {/snippet}
        </PopoverTrigger>
        <PopoverContent class="w-56 overflow-hidden rounded-lg p-0" align="end">
            <Sidebar collapsible="none" class="bg-transparent">
                <SidebarContent>
                    {#each data as group (group[0].label)}
                        <SidebarGroup class="border-b last:border-none">
                            <SidebarGroupContent class="gap-0">
                                <SidebarMenu>
                                    {#each group as item (item.label)}
                                        <SidebarMenuItem>
                                            <SidebarMenuButton>
                                                <Icon name={item.icon} /> <span>{item.label}</span>
                                            </SidebarMenuButton>
                                        </SidebarMenuItem>
                                    {/each}
                                </SidebarMenu>
                            </SidebarGroupContent>
                        </SidebarGroup>
                    {/each}
                </SidebarContent>
            </Sidebar>
        </PopoverContent>
    </Popover>
</div>
