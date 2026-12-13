<script lang="ts">
    /**
     * define import
     */
    import { useShortcut } from '@/frontend/composables/useShortcut';

    import {
        ContextMenu,
        ContextMenuCheckboxItem,
        ContextMenuContent,
        ContextMenuItem,
        ContextMenuLabel,
        ContextMenuRadioGroup,
        ContextMenuRadioItem,
        ContextMenuSeparator,
        ContextMenuShortcut,
        ContextMenuSub,
        ContextMenuSubContent,
        ContextMenuSubTrigger,
        ContextMenuTrigger,
    } from '@/frontend/components/ui/context-menu';

    /**
     * define initialization
     */
    const shortcut = useShortcut();
</script>

<ContextMenu>
    <ContextMenuTrigger class="flex h-[150px] w-[300px] items-center justify-center rounded-md border border-dashed text-sm">Right click here</ContextMenuTrigger>
    <ContextMenuContent class="w-52">
        <ContextMenuItem inset>
            Back
            <ContextMenuShortcut>{shortcut.label('mod+[')}</ContextMenuShortcut>
        </ContextMenuItem>
        <ContextMenuItem inset disabled>
            Forward
            <ContextMenuShortcut>{shortcut.label('mod+]')}</ContextMenuShortcut>
        </ContextMenuItem>
        <ContextMenuItem inset>
            Reload
            <ContextMenuShortcut>{shortcut.label('mod+r')}</ContextMenuShortcut>
        </ContextMenuItem>
        <ContextMenuSub>
            <ContextMenuSubTrigger inset>More Tools</ContextMenuSubTrigger>
            <ContextMenuSubContent class="w-44">
                <ContextMenuItem>Save Page...</ContextMenuItem>
                <ContextMenuItem>Create Shortcut...</ContextMenuItem>
                <ContextMenuItem>Name Window...</ContextMenuItem>
                <ContextMenuSeparator />
                <ContextMenuItem>Developer Tools</ContextMenuItem>
                <ContextMenuSeparator />
                <ContextMenuItem variant="destructive">Delete</ContextMenuItem>
            </ContextMenuSubContent>
        </ContextMenuSub>
        <ContextMenuSeparator />
        <ContextMenuCheckboxItem checked>Show Bookmarks</ContextMenuCheckboxItem>
        <ContextMenuCheckboxItem>Show Full URLs</ContextMenuCheckboxItem>
        <ContextMenuSeparator />
        <ContextMenuRadioGroup value="pedro">
            <ContextMenuLabel inset>People</ContextMenuLabel>
            <ContextMenuRadioItem value="pedro">Pedro Duarte</ContextMenuRadioItem>
            <ContextMenuRadioItem value="colm">Colm Tuite</ContextMenuRadioItem>
        </ContextMenuRadioGroup>
    </ContextMenuContent>
</ContextMenu>
