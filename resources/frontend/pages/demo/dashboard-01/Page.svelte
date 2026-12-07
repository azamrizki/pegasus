<script lang="ts">
    /**
     * define import
     */
    import { SidebarInset, SidebarProvider } from '@/frontend/components/ui/sidebar';
    import { Toaster } from '@/frontend/components/ui/sonner';
    import { useSiteToaster } from '@/frontend/components/demo/sonner/siteToaster.svelte';

    import Portal from '@/frontend/components/core/Portal.svelte';

    import AppSidebar from './AppSidebar.svelte';
    import ChartAreaInteractive from './ChartAreaInteractive.svelte';
    import { tableData } from './data';
    import DataTable from './DataTable.svelte';
    import SectionCards from './SectionCards.svelte';
    import SiteHeader from './SiteHeader.svelte';

    /**
     * define initialization
     *
     * ui.shadcn.com renders the <Toaster /> of the table's save toasts in its root layout; the block stands in for it.
     */
    const site = useSiteToaster();
</script>

<SidebarProvider style="--sidebar-width: calc(var(--spacing) * 72); --header-height: calc(var(--spacing) * 12);">
    <AppSidebar variant="inset" />
    <SidebarInset>
        <SiteHeader />
        <div class="flex flex-1 flex-col">
            <div class="@container/main flex flex-1 flex-col gap-2">
                <div class="flex flex-col gap-4 py-4 md:gap-6 md:py-6">
                    <SectionCards />
                    <div class="px-4 lg:px-6">
                        <ChartAreaInteractive />
                    </div>
                    <DataTable data={tableData} />
                </div>
            </div>
        </div>
    </SidebarInset>
</SidebarProvider>

{#if site.active}
    <Portal>
        <Toaster position="top-center" toastOptions={{ classNames: { toast: 'cn-toast' } }} />
    </Portal>
{/if}
