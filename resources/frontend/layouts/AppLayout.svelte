<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Flash } from '@/frontend/types';

    import { page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useToast } from '@/frontend/composables/useToast';
    import { ConfirmState, setConfirmContext } from '@/frontend/stores/confirm.svelte';
    import { screenLock } from '@/frontend/stores/lock.svelte';

    import { SidebarInset, SidebarProvider } from '@/frontend/components/ui/sidebar';
    import { Toaster } from '@/frontend/components/ui/sonner';
    import ConfirmDialog from '@/frontend/layouts/parts/ConfirmDialog.svelte';
    import Footer from '@/frontend/layouts/parts/Footer.svelte';
    import IdleLock from '@/frontend/layouts/parts/IdleLock.svelte';
    import ImpersonationBanner from '@/frontend/layouts/parts/ImpersonationBanner.svelte';
    import LockScreen from '@/frontend/layouts/parts/LockScreen.svelte';
    import PageHeader from '@/frontend/layouts/parts/PageHeader.svelte';
    import Sidebar from '@/frontend/layouts/parts/Sidebar.svelte';
    import Topbar from '@/frontend/layouts/parts/Topbar.svelte';

    /**
     * define types
     *
     * `title` is a layout prop: a page without a `pageHeader` names itself with setLayoutProps({ title }).
     */
    interface Props {
        title?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { title, children }: Props = $props();

    /**
     * define initialization
     */
    const toast = useToast();

    /**
     * define injection
     *
     * One confirm dialog per layout instance, shared with the pages through context (never module state,
     * so SSR requests stay apart).
     */
    const confirm = new ConfirmState();
    setConfirmContext(confirm);

    /**
     * define variable
     */
    const appName = $derived(String(page.props.name ?? ''));
    const sidebarOpen = page.props.sidebarOpen !== false;

    /**
     * The sidebar's spacer takes its place in the flex row, so a right sidebar comes after the content (config/ui.php).
     */
    const sidebarSide = $derived(page.props.ui.sidebar.side);

    /**
     * A partial reload keeps the previous `flash` prop (it is not in the response) and a history visit restores
     * an old page: both would replay a message already shown, so they are flagged before the page changes.
     */
    let replay = false;

    onMount(() =>
        router.on('start', (event) => {
            replay = event.detail.visit.only.length > 0 || event.detail.visit.except.length > 0;
        }),
    );

    /**
     * define effect
     *
     * Session flash lives for one request, so every other page change brings messages that are new.
     * Toasts are an external side effect: nothing is written back to component state.
     */
    $effect(() => {
        const flash = page.props.flash as Flash | undefined;
        if (!flash || replay) return;
        if (flash.success) toast.success(flash.success);
        if (flash.error) toast.error(flash.error);
        if (flash.warning) toast.warning(flash.warning);
        if (flash.info) toast.info(flash.info);
    });
</script>

<svelte:window onpopstate={() => (replay = true)} />

<SidebarProvider defaultOpen={sidebarOpen}>
    {#if sidebarSide === 'left'}
        <Sidebar {appName} />
    {/if}
    <SidebarInset>
        <ImpersonationBanner />
        <Topbar {appName} {title} />
        <div class="app-content">
            <PageHeader />
            {@render children?.()}
        </div>
        <Footer {appName} />
    </SidebarInset>
    {#if sidebarSide === 'right'}
        <Sidebar {appName} />
    {/if}
</SidebarProvider>

<ConfirmDialog state={confirm} />
<IdleLock />
{#if screenLock.locked}
    <LockScreen />
{/if}
<Toaster
    position="top-center"
    expand={false}
    visibleToasts={5}
    toastOptions={{
        unstyled: true,
        classNames: {
            toast: 'sonner-toast',
            title: 'sonner-title',
            description: 'sonner-description',
            actionButton: 'sonner-action',
            cancelButton: 'sonner-cancel',
            closeButton: 'sonner-close',
        },
    }}
/>
