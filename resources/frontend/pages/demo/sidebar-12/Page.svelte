<script lang="ts">
    /**
     * define import
     */
    import { Breadcrumb, BreadcrumbItem, BreadcrumbList, BreadcrumbPage } from '@/frontend/components/ui/breadcrumb';
    import { Separator } from '@/frontend/components/ui/separator';
    import { SidebarInset, SidebarProvider, SidebarTrigger } from '@/frontend/components/ui/sidebar';

    import AppSidebar from './AppSidebar.svelte';

    /**
     * define variable
     */
    const days = Array.from({ length: 20 }, (_, index) => index);
</script>

<SidebarProvider>
    <AppSidebar />
    <SidebarInset>
        <header class="sticky top-0 flex h-16 shrink-0 items-center gap-2 border-b bg-background px-4">
            <SidebarTrigger class="-ml-1" />
            <Separator orientation="vertical" class="mr-2 data-[orientation=vertical]:h-4" />
            <Breadcrumb>
                <BreadcrumbList>
                    <BreadcrumbItem>
                        <BreadcrumbPage>October 2024</BreadcrumbPage>
                    </BreadcrumbItem>
                </BreadcrumbList>
            </Breadcrumb>
        </header>
        <div class="flex flex-1 flex-col gap-4 p-4">
            <div class="grid auto-rows-min gap-4 md:grid-cols-5">
                {#each days as day (day)}
                    <div class="aspect-square rounded-xl bg-muted/50"></div>
                {/each}
            </div>
        </div>
    </SidebarInset>
</SidebarProvider>
