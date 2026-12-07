<script lang="ts">
    /**
     * define import
     */
    import { Breadcrumb, BreadcrumbItem, BreadcrumbList, BreadcrumbPage } from '@/frontend/components/ui/breadcrumb';
    import { Separator } from '@/frontend/components/ui/separator';
    import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/frontend/components/ui/sidebar';

    import AppSidebar from './AppSidebar.svelte';
    import NavActions from './NavActions.svelte';
</script>

<SidebarProvider>
    <AppSidebar />
    <SidebarInset>
        <header class="flex h-14 shrink-0 items-center gap-2">
            <div class="flex flex-1 items-center gap-2 px-3">
                <SidebarTrigger />
                <Separator orientation="vertical" class="mr-2 data-[orientation=vertical]:h-4" />
                <Breadcrumb>
                    <BreadcrumbList>
                        <BreadcrumbItem>
                            <BreadcrumbPage class="line-clamp-1">Project Management & Task Tracking</BreadcrumbPage>
                        </BreadcrumbItem>
                    </BreadcrumbList>
                </Breadcrumb>
            </div>
            <div class="ml-auto px-3">
                <NavActions />
            </div>
        </header>
        <div class="flex flex-1 flex-col gap-4 px-4 py-10">
            <div class="mx-auto h-24 w-full max-w-3xl rounded-xl bg-muted/50"></div>
            <div class="mx-auto h-full w-full max-w-3xl rounded-xl bg-muted/50"></div>
        </div>
    </SidebarInset>
</SidebarProvider>
