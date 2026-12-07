<script lang="ts">
    /**
     * define import
     */
    import { untrack } from 'svelte';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        versions: string[];
        defaultVersion: string;
    }

    /**
     * define props
     */
    let { versions, defaultVersion }: Props = $props();

    /**
     * define variable
     *
     * The selection starts at `defaultVersion` and is the switcher's own state from then on.
     */
    let selectedVersion = $state(untrack(() => defaultVersion));
</script>

<SidebarMenu>
    <SidebarMenuItem>
        <DropdownMenu>
            <DropdownMenuTrigger>
                {#snippet child({ props })}
                    <SidebarMenuButton {...props} size="lg" class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground">
                        <div class="flex aspect-square size-8 items-center justify-center rounded-lg bg-sidebar-primary text-sidebar-primary-foreground">
                            <Icon name="gallery-vertical-end" class="size-4" />
                        </div>
                        <div class="flex flex-col gap-0.5 leading-none">
                            <span class="font-medium">Documentation</span>
                            <span class="">v{selectedVersion}</span>
                        </div>
                        <Icon name="chevrons-up-down" class="ml-auto" />
                    </SidebarMenuButton>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent class="w-(--radix-dropdown-menu-trigger-width)" align="start">
                {#each versions as version (version)}
                    <DropdownMenuItem onSelect={() => (selectedVersion = version)}>
                        v{version}{' '}
                        {#if version === selectedVersion}
                            <Icon name="check" class="ml-auto" />
                        {/if}
                    </DropdownMenuItem>
                {/each}
            </DropdownMenuContent>
        </DropdownMenu>
    </SidebarMenuItem>
</SidebarMenu>
