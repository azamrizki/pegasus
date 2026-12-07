<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { page } from '@inertiajs/svelte';

    import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar';
    import Sidebar from '@/layouts/included/Sidebar.svelte';
    import Topbar from '@/layouts/included/Topbar.svelte';

    /**
     * define types
     */
    interface Props {
        children?: Snippet;
    }

    /**
     * define props
     */
    let { children }: Props = $props();

    /**
     * define variable
     */
    const appName = $derived(String(page.props.name ?? ''));
    const title = $derived(page.component);
</script>

<SidebarProvider>
    <Sidebar {appName} />
    <SidebarInset>
        <Topbar {appName} {title} />
        <div class="app-content">
            {@render children?.()}
        </div>
    </SidebarInset>
</SidebarProvider>
