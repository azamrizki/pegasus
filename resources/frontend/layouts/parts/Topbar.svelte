<script lang="ts">
    /**
     * define import
     */
    import type { PageHeader } from '@/frontend/types';

    import { Link, page, router } from '@inertiajs/svelte';
    import { toIconName } from '@/frontend/utils/icon';

    import { Breadcrumb, BreadcrumbItem, BreadcrumbLink, BreadcrumbList, BreadcrumbPage, BreadcrumbSeparator } from '@/frontend/components/ui/breadcrumb';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Separator } from '@/frontend/components/ui/separator';
    import { SidebarTrigger } from '@/frontend/components/ui/sidebar';
    import CommandPalette from '@/frontend/layouts/parts/CommandPalette.svelte';
    import LocaleSwitcher from '@/frontend/layouts/parts/LocaleSwitcher.svelte';
    import NavUser from '@/frontend/layouts/parts/NavUser.svelte';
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
     * page set with setLayoutProps({ title }). The content width is a preference (pages/settings/Preferences).
     */
    const header = $derived((page.props.pageHeader as PageHeader | null | undefined) ?? null);
    const heading = $derived(header?.label ?? title ?? '');
    const collapsible = $derived(page.props.ui.sidebar.collapsible !== 'none');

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
        {#if page.props.auth.user}
            <CommandPalette />
        {/if}
        <LocaleSwitcher onchange={changeLocale} />
        <ThemeToggle />
        {#if page.props.auth.user}
            <NotificationBell />
            <Separator orientation="vertical" class="header-actions-divider" />
            <NavUser variant="header" />
        {/if}
    </div>
</header>
