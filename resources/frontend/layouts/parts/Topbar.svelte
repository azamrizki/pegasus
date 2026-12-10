<script lang="ts">
    /**
     * define import
     */
    import type { PageHeader } from '@/frontend/types';

    import { Link, page, router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { toIconName } from '@/frontend/utils/icon';

    import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/frontend/components/ui/breadcrumb';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Separator } from '@/frontend/components/ui/separator';
    import { SidebarTrigger } from '@/frontend/components/ui/sidebar';
    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';
    import LocaleSwitcher from '@/frontend/layouts/parts/LocaleSwitcher.svelte';
    import NotificationBell from '@/frontend/layouts/parts/NotificationBell.svelte';
    import ThemeToggle from '@/frontend/layouts/parts/ThemeToggle.svelte';

    /**
     * define types
     */
    interface Props {
        appName: string;
        title?: string;
    }

    /**
     * define props
     */
    let { appName, title }: Props = $props();

    /**
     * define variable
     *
     * The heading is the module's menu entry (`pageHeader`, sent by module controllers), else the title the
     * page set with setLayoutProps({ title }). The content width is set on <html> by the inline script in
     * app.blade.php before first paint, so the toggle reads it back once mounted.
     */
    const header = $derived((page.props.pageHeader as PageHeader | null | undefined) ?? null);
    const heading = $derived(header?.label ?? title ?? '');
    const collapsible = $derived(page.props.ui.sidebar.collapsible !== 'none');
    let layout = $state<'full' | 'contained'>('full');

    onMount(() => {
        layout = document.documentElement.dataset.layout === 'contained' ? 'contained' : 'full';
    });

    /**
     * switch the content between full width and a centred container, and remember the choice;
     * clicking the pressed item again (which empties a single toggle group) keeps the current one
     */
    function setLayout(next: string) {
        if (next !== 'full' && next !== 'contained') return;
        layout = next;
        document.documentElement.dataset.layout = next;
        localStorage.setItem('layout', next);
    }

    /**
     * store the picked locale; the response carries the new `locale` and its translations
     */
    function changeLocale(locale: string) {
        router.put('/settings/preferences', { locale }, { preserveScroll: true });
    }
</script>

<header class="app-header">
    {#if collapsible}
        <SidebarTrigger class="header-trigger" />
        <Separator orientation="vertical" class="header-divider" />
    {/if}

    <Breadcrumb>
        <BreadcrumbList>
            <BreadcrumbItem class={[{ 'header-crumb-root': heading }]}>
                <BreadcrumbLink>
                    {#snippet child({ props })}
                        <Link href="/" {...props}>{appName}</Link>
                    {/snippet}
                </BreadcrumbLink>
            </BreadcrumbItem>
            {#if heading}
                <BreadcrumbSeparator class="header-crumb-separator" />
                <BreadcrumbItem>
                    <BreadcrumbPage class="header-title">
                        {#if header?.icon}
                            <Icon name={toIconName(header.icon)} class="header-title-icon" />
                        {/if}
                        {heading}
                    </BreadcrumbPage>
                </BreadcrumbItem>
            {/if}
        </BreadcrumbList>
    </Breadcrumb>

    <div class="header-actions">
        <ToggleGroup type="single" variant="outline" size="sm" class="header-layout" aria-label="Content width" bind:value={() => layout, setLayout}>
            <ToggleGroupItem value="full" aria-label="Full width">
                <Icon name="maximize-2" />
            </ToggleGroupItem>
            <ToggleGroupItem value="contained" aria-label="Contained">
                <Icon name="minimize-2" />
            </ToggleGroupItem>
        </ToggleGroup>
        <LocaleSwitcher onchange={changeLocale} />
        <ThemeToggle />
        {#if page.props.auth.user}
            <NotificationBell />
        {/if}
    </div>
</header>
