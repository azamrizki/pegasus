<script lang="ts">
    /**
     * define import
     */
    import { page, router } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Avatar, AvatarFallback } from '@/frontend/components/ui/avatar';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuGroup,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/frontend/components/ui/sidebar';
    import { lockScreen } from '@/frontend/utils/lock';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const sidebar = useSidebar();

    /**
     * define variable
     */
    const user = $derived(page.props.auth?.user ?? null);
    const name = $derived(user?.fullname || user?.username || '');
    const initials = $derived(
        name
            .split(/\s+/)
            .map((word) => word[0] ?? '')
            .join('')
            .slice(0, 2)
            .toUpperCase() || '?',
    );

    /**
     * open the operator's own settings
     */
    function openSettings() {
        sidebar.setOpenMobile(false);
        router.visit('/settings/profile');
    }

    /**
     * lock the screen until the PIN is entered, then come back to this page
     */
    function lock() {
        sidebar.setOpenMobile(false);
        lockScreen(page.url);
    }

    /**
     * sign the operator out
     */
    function logout() {
        router.post('/auth/logout');
    }
</script>

{#snippet identity()}
    <Avatar class="nav-user-avatar">
        <AvatarFallback class="nav-user-avatar">{initials}</AvatarFallback>
    </Avatar>
    <div class="nav-user-identity">
        <span class="nav-user-name">{name}</span>
        <span class="nav-user-email">{user?.email ?? user?.username ?? ''}</span>
    </div>
{/snippet}

{#if user}
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <SidebarMenuButton {...props} size="lg" class="nav-user-trigger">
                            {@render identity()}
                            <Icon name="chevrons-up-down" class="ml-auto size-4" />
                        </SidebarMenuButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent class="nav-user-menu" side={sidebar.isMobile ? 'bottom' : 'right'} align="end" sideOffset={4}>
                    <DropdownMenuLabel class="p-0 font-normal">
                        <div class="nav-user-header">
                            {@render identity()}
                        </div>
                    </DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    <DropdownMenuGroup>
                        <DropdownMenuItem onSelect={openSettings}>
                            <Icon name="tabler:settings" />
                            {t('common.settings')}
                        </DropdownMenuItem>
                    </DropdownMenuGroup>
                    <DropdownMenuSeparator />
                    {#if page.props.auth.pin}
                        <DropdownMenuItem onSelect={lock}>
                            <Icon name="tabler:lock" />
                            {t('common.lockScreen')}
                        </DropdownMenuItem>
                    {/if}
                    <DropdownMenuItem onSelect={logout}>
                        <Icon name="tabler:logout" />
                        {t('common.logout')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
{/if}
