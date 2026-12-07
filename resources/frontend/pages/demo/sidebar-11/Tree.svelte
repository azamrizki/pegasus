<script lang="ts">
    /**
     * define import
     */
    import type { TreeItem } from './data';

    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { Icon } from '@/frontend/components/ui/icon';
    import { SidebarMenuButton, SidebarMenuItem, SidebarMenuSub } from '@/frontend/components/ui/sidebar';

    import { treeName } from './data';
    import Tree from './Tree.svelte';

    /**
     * define types
     */
    interface Props {
        item: TreeItem;
    }

    /**
     * define props
     */
    let { item }: Props = $props();

    /**
     * define variable
     */
    const entries = $derived(Array.isArray(item) ? item : [item]);
    const name = $derived(treeName(entries[0]));
    const items = $derived(entries.slice(1));
</script>

{#if !items.length}
    <SidebarMenuButton isActive={name === 'button.tsx'} class="data-[active=true]:bg-transparent">
        <Icon name="file" />
        {name}
    </SidebarMenuButton>
{:else}
    <SidebarMenuItem>
        <Collapsible class="group/collapsible [&[data-state=open]>button>svg:first-child]:rotate-90" defaultOpen={name === 'components' || name === 'ui'}>
            <CollapsibleTrigger>
                {#snippet child({ props })}
                    <SidebarMenuButton {...props}>
                        <Icon name="chevron-right" class="transition-transform" />
                        <Icon name="folder" />
                        {name}
                    </SidebarMenuButton>
                {/snippet}
            </CollapsibleTrigger>
            <CollapsibleContent>
                <SidebarMenuSub>
                    {#each items as subItem (treeName(subItem))}
                        <Tree item={subItem} />
                    {/each}
                </SidebarMenuSub>
            </CollapsibleContent>
        </Collapsible>
    </SidebarMenuItem>
{/if}
