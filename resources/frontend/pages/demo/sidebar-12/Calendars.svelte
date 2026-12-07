<script lang="ts">
    /**
     * define import
     */
    import type { CalendarGroup } from './data';

    import { Collapsible, CollapsibleContent, CollapsibleTrigger } from '@/frontend/components/ui/collapsible';
    import { Icon } from '@/frontend/components/ui/icon';
    import {
        SidebarGroup,
        SidebarGroupContent,
        SidebarGroupLabel,
        SidebarMenu,
        SidebarMenuButton,
        SidebarMenuItem,
        SidebarSeparator,
    } from '@/frontend/components/ui/sidebar';

    /**
     * define types
     */
    interface Props {
        calendars: CalendarGroup[];
    }

    /**
     * define props
     */
    let { calendars }: Props = $props();
</script>

{#each calendars as calendar, index (calendar.name)}
    <SidebarGroup class="py-0">
        <Collapsible defaultOpen={index === 0} class="group/collapsible">
            <SidebarGroupLabel class="group/label w-full text-sm text-sidebar-foreground hover:bg-sidebar-accent hover:text-sidebar-accent-foreground">
                {#snippet child({ props })}
                    <CollapsibleTrigger {...props}>
                        {calendar.name}{' '}
                        <Icon name="chevron-right" class="ml-auto transition-transform group-data-[state=open]/collapsible:rotate-90" />
                    </CollapsibleTrigger>
                {/snippet}
            </SidebarGroupLabel>
            <CollapsibleContent>
                <SidebarGroupContent>
                    <SidebarMenu>
                        {#each calendar.items as item, itemIndex (item)}
                            <SidebarMenuItem>
                                <SidebarMenuButton>
                                    <div
                                        data-active={itemIndex < 2}
                                        class="group/calendar-item flex aspect-square size-4 shrink-0 items-center justify-center rounded-sm border border-sidebar-border text-sidebar-primary-foreground data-[active=true]:border-sidebar-primary data-[active=true]:bg-sidebar-primary"
                                    >
                                        <Icon name="check" class="hidden size-3 group-data-[active=true]/calendar-item:block" />
                                    </div>
                                    {item}
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        {/each}
                    </SidebarMenu>
                </SidebarGroupContent>
            </CollapsibleContent>
        </Collapsible>
    </SidebarGroup>
    <SidebarSeparator class="mx-0" />
{/each}
