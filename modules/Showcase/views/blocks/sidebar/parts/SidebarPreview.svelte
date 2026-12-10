<!--
@component
SidebarPreview — shadcn's sidebar in a small frame, to show one combination of the `config/ui.php` sidebar options
(`variant`, `collapsible`, `side`) without touching the app's own sidebar. The toggle button changes only this
preview: it does not call SidebarTrigger, which would store the state in the app's `sidebar_state` cookie.

```svelte
<SidebarPreview variant="inset" collapsible="icon" side="left" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { SidebarCollapsible, SidebarSide, SidebarVariant } from '@/frontend/components/ui/sidebar';

    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        Sidebar,
        SidebarContent,
        SidebarFooter,
        SidebarGroup,
        SidebarGroupContent,
        SidebarGroupLabel,
        SidebarHeader,
        SidebarInset,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarProvider,
    } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        variant?: SidebarVariant;
        collapsible?: SidebarCollapsible;
        side?: SidebarSide;
        /** start folded */
        collapsed?: boolean;
    }

    /**
     * define props
     */
    let { variant = 'sidebar', collapsible = 'icon', side = 'left', collapsed = false }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Seeded once from the prop: the toggle owns the state from then on.
     */
    let open = $state(untrack(() => !collapsed));
    const items: { key: string; icon: IconName }[] = [
        { key: 'dashboard', icon: 'house' },
        { key: 'inbox', icon: 'inbox' },
        { key: 'calendar', icon: 'calendar' },
        { key: 'search', icon: 'search' },
        { key: 'settings', icon: 'settings' },
    ];

    /**
     * fold or unfold this preview's sidebar
     */
    function toggle() {
        open = !open;
    }
</script>

{#snippet panel()}
    <Sidebar {variant} {collapsible} {side}>
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg">
                        <span class="showcase-blocks-sidebar-logo">
                            <Icon name="gallery-vertical-end" />
                        </span>
                        <span class="showcase-blocks-sidebar-brand">{t('showcase.blocks.sidebar.brand')}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>
        <SidebarContent>
            <SidebarGroup>
                <SidebarGroupLabel>{t('showcase.blocks.sidebar.group')}</SidebarGroupLabel>
                <SidebarGroupContent>
                    <SidebarMenu>
                        {#each items as item, index (item.key)}
                            <SidebarMenuItem>
                                <SidebarMenuButton isActive={index === 0} tooltip={t(`showcase.blocks.sidebar.items.${item.key}`)}>
                                    <Icon name={item.icon} />
                                    <span>{t(`showcase.blocks.sidebar.items.${item.key}`)}</span>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        {/each}
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarContent>
        <SidebarFooter>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton tooltip={t('showcase.blocks.sidebar.items.account')}>
                        <Icon name="users" />
                        <span>{t('showcase.blocks.sidebar.items.account')}</span>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
    </Sidebar>
{/snippet}

<div class="showcase-blocks-frame" data-kind="sidebar">
    <SidebarProvider bind:open>
        {#if side === 'left'}
            {@render panel()}
        {/if}
        <SidebarInset>
            <header class="showcase-blocks-sidebar-header">
                {#if collapsible !== 'none'}
                    <Button variant="ghost" size="icon-sm" onclick={toggle} aria-label={t('showcase.blocks.sidebar.toggle')} title={t('showcase.blocks.sidebar.toggle')}>
                        <Icon name="panel-left" />
                    </Button>
                {/if}
                <span>{t('showcase.blocks.sidebar.items.dashboard')}</span>
            </header>
            <div class="showcase-blocks-sidebar-body">
                <div class="showcase-blocks-sidebar-tile"></div>
                <div class="showcase-blocks-sidebar-tile"></div>
                <div class="showcase-blocks-sidebar-tile"></div>
                <div class="showcase-blocks-sidebar-wide"></div>
            </div>
        </SidebarInset>
        {#if side === 'right'}
            {@render panel()}
        {/if}
    </SidebarProvider>
</div>
