<script lang="ts">
    /**
     * define import
     */
    import { Button } from '@/frontend/components/ui/button';
    import {
        DropdownMenu,
        DropdownMenuCheckboxItem,
        DropdownMenuContent,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';

    /**
     * define variable
     */
    let showStatusBar = $state(true);
    let showActivityBar = $state(false);
    let showPanel = $state(false);
</script>

<DropdownMenu>
    <DropdownMenuTrigger>
        {#snippet child({ props })}
            <Button variant="outline" {...props}>Open</Button>
        {/snippet}
    </DropdownMenuTrigger>
    <DropdownMenuContent class="w-56">
        <DropdownMenuLabel>Appearance</DropdownMenuLabel>
        <DropdownMenuSeparator />
        <DropdownMenuCheckboxItem bind:checked={showStatusBar}>Status Bar</DropdownMenuCheckboxItem>
        <DropdownMenuCheckboxItem bind:checked={showActivityBar} disabled>Activity Bar</DropdownMenuCheckboxItem>
        <DropdownMenuCheckboxItem bind:checked={showPanel}>Panel</DropdownMenuCheckboxItem>
    </DropdownMenuContent>
</DropdownMenu>
