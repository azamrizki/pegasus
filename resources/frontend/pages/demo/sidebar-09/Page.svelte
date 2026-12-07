<script lang="ts">
    /**
     * define import
     */
    import {
        Breadcrumb,
        BreadcrumbItem,
        BreadcrumbLink,
        BreadcrumbList,
        BreadcrumbPage,
        BreadcrumbSeparator,
    } from '@/frontend/components/ui/breadcrumb';
    import { Separator } from '@/frontend/components/ui/separator';
    import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/frontend/components/ui/sidebar';

    import AppSidebar from './AppSidebar.svelte';

    /**
     * define variable
     */
    const rows = Array.from({ length: 24 }, (_, index) => index);
</script>

<SidebarProvider style="--sidebar-width: 350px">
    <AppSidebar />
    <SidebarInset>
        <header class="sticky top-0 flex shrink-0 items-center gap-2 border-b bg-background p-4">
            <SidebarTrigger class="-ml-1" />
            <Separator orientation="vertical" class="mr-2 data-[orientation=vertical]:h-4" />
            <Breadcrumb>
                <BreadcrumbList>
                    <BreadcrumbItem class="hidden md:block">
                        <BreadcrumbLink href="#">All Inboxes</BreadcrumbLink>
                    </BreadcrumbItem>
                    <BreadcrumbSeparator class="hidden md:block" />
                    <BreadcrumbItem>
                        <BreadcrumbPage>Inbox</BreadcrumbPage>
                    </BreadcrumbItem>
                </BreadcrumbList>
            </Breadcrumb>
        </header>
        <div class="flex flex-1 flex-col gap-4 p-4">
            {#each rows as index (index)}
                <div class="aspect-video h-12 w-full rounded-lg bg-muted/50"></div>
            {/each}
        </div>
    </SidebarInset>
</SidebarProvider>
