<script lang="ts">
    /**
     * define import
     */
    import type { Team } from './data';

    import { untrack } from 'svelte';
    import {
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuShortcut,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        teams: Team[];
    }

    /**
     * define props
     */
    let { teams }: Props = $props();

    /**
     * define injection
     */
    const sidebar = useSidebar();

    /**
     * define variable
     */
    let activeTeam = $state(untrack(() => teams[0]));
</script>

{#if activeTeam}
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <SidebarMenuButton {...props} size="lg" class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground">
                            <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                                <Icon name={activeTeam.logo} class="size-4" />
                            </div>
                            <div class="grid flex-1 text-left text-sm leading-tight">
                                <span class="truncate font-medium">{activeTeam.name}</span>
                                <span class="truncate text-xs">{activeTeam.plan}</span>
                            </div>
                            <Icon name="chevrons-up-down" class="ml-auto" />
                        </SidebarMenuButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                    align="start"
                    side={sidebar.isMobile ? 'bottom' : 'right'}
                    sideOffset={4}
                >
                    <DropdownMenuLabel class="text-xs text-muted-foreground">Teams</DropdownMenuLabel>
                    {#each teams as team, index (team.name)}
                        <DropdownMenuItem onclick={() => (activeTeam = team)} class="gap-2 p-2">
                            <div class="flex size-6 items-center justify-center rounded-md border">
                                <Icon name={team.logo} class="size-3.5 shrink-0" />
                            </div>
                            {team.name}
                            <DropdownMenuShortcut>⌘{index + 1}</DropdownMenuShortcut>
                        </DropdownMenuItem>
                    {/each}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem class="gap-2 p-2">
                        <div class="flex size-6 items-center justify-center rounded-md border bg-transparent">
                            <Icon name="plus" class="size-4" />
                        </div>
                        <div class="font-medium text-muted-foreground">Add team</div>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
{/if}
