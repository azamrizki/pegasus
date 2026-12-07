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
    import { SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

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
                        <SidebarMenuButton {...props} class="w-fit px-1.5">
                            <div class="flex aspect-square size-5 items-center justify-center rounded-md bg-sidebar-primary text-sidebar-primary-foreground">
                                <Icon name={activeTeam.logo} class="size-3" />
                            </div>
                            <span class="truncate font-medium">{activeTeam.name}</span>
                            <Icon name="chevron-down" class="opacity-50" />
                        </SidebarMenuButton>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent class="w-64 rounded-lg" align="start" side="bottom" sideOffset={4}>
                    <DropdownMenuLabel class="text-xs text-muted-foreground">Teams</DropdownMenuLabel>
                    {#each teams as team, index (team.name)}
                        <DropdownMenuItem onclick={() => (activeTeam = team)} class="gap-2 p-2">
                            <div class="flex size-6 items-center justify-center rounded-xs border">
                                <Icon name={team.logo} class="size-4 shrink-0" />
                            </div>
                            {team.name}
                            <DropdownMenuShortcut>⌘{index + 1}</DropdownMenuShortcut>
                        </DropdownMenuItem>
                    {/each}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem class="gap-2 p-2">
                        <div class="flex size-6 items-center justify-center rounded-md border bg-background">
                            <Icon name="plus" class="size-4" />
                        </div>
                        <div class="font-medium text-muted-foreground">Add team</div>
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
{/if}
