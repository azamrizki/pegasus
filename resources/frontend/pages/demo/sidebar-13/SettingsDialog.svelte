<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';

    import {
        Breadcrumb,
        BreadcrumbItem,
        BreadcrumbLink,
        BreadcrumbList,
        BreadcrumbPage,
        BreadcrumbSeparator,
    } from '@/frontend/components/ui/breadcrumb';
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        Sidebar,
        SidebarContent,
        SidebarGroup,
        SidebarGroupContent,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarProvider,
    } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface NavItem {
        name: string;
        icon: IconName;
    }

    /**
     * define variable
     */
    const data: { nav: NavItem[] } = {
        nav: [
            { name: 'Notifications', icon: 'bell' },
            { name: 'Navigation', icon: 'menu' },
            { name: 'Home', icon: 'house' },
            { name: 'Appearance', icon: 'paintbrush' },
            { name: 'Messages & media', icon: 'message-circle' },
            { name: 'Language & region', icon: 'globe' },
            { name: 'Accessibility', icon: 'keyboard' },
            { name: 'Mark as read', icon: 'check' },
            { name: 'Audio & video', icon: 'video' },
            { name: 'Connected accounts', icon: 'link' },
            { name: 'Privacy & visibility', icon: 'lock' },
            { name: 'Advanced', icon: 'settings' },
        ],
    };

    const rows = Array.from({ length: 10 }, (_, index) => index);

    let open = $state(true);
</script>

<Dialog bind:open>
    <DialogTrigger>
        {#snippet child({ props })}
            <Button {...props} size="sm">Open Dialog</Button>
        {/snippet}
    </DialogTrigger>
    <DialogContent class="overflow-hidden p-0 md:max-h-[500px] md:max-w-[700px] lg:max-w-[800px]">
        <DialogTitle class="sr-only">Settings</DialogTitle>
        <DialogDescription class="sr-only">Customize your settings here.</DialogDescription>
        <SidebarProvider class="items-start">
            <Sidebar collapsible="none" class="hidden md:flex">
                <SidebarContent>
                    <SidebarGroup>
                        <SidebarGroupContent>
                            <SidebarMenu>
                                {#each data.nav as item (item.name)}
                                    <SidebarMenuItem>
                                        <SidebarMenuButton isActive={item.name === 'Messages & media'}>
                                            {#snippet child({ props })}
                                                <!-- svelte-ignore a11y_invalid_attribute -->
                                                <a href="#" {...props}>
                                                    <Icon name={item.icon} />
                                                    <span>{item.name}</span>
                                                </a>
                                            {/snippet}
                                        </SidebarMenuButton>
                                    </SidebarMenuItem>
                                {/each}
                            </SidebarMenu>
                        </SidebarGroupContent>
                    </SidebarGroup>
                </SidebarContent>
            </Sidebar>
            <main class="flex h-[480px] flex-1 flex-col overflow-hidden">
                <header class="flex h-16 shrink-0 items-center gap-2 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12">
                    <div class="flex items-center gap-2 px-4">
                        <Breadcrumb>
                            <BreadcrumbList>
                                <BreadcrumbItem class="hidden md:block">
                                    <BreadcrumbLink href="#">Settings</BreadcrumbLink>
                                </BreadcrumbItem>
                                <BreadcrumbSeparator class="hidden md:block" />
                                <BreadcrumbItem>
                                    <BreadcrumbPage>Messages & media</BreadcrumbPage>
                                </BreadcrumbItem>
                            </BreadcrumbList>
                        </Breadcrumb>
                    </div>
                </header>
                <div class="flex flex-1 flex-col gap-4 overflow-y-auto p-4 pt-0">
                    {#each rows as row (row)}
                        <div class="aspect-video max-w-3xl rounded-xl bg-muted/50"></div>
                    {/each}
                </div>
            </main>
        </SidebarProvider>
    </DialogContent>
</Dialog>
