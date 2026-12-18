<!--
@component
DataTableMenuAnchor — renders nothing; inside a ContextMenu, `at(x, y)` anchors the menu to that point of the viewport,
the way ContextMenuTrigger does for its own right clicks.
-->
<script lang="ts">
    /**
     * define import
     */
    import { getMenuContext } from '@/frontend/components/core/menu';

    /**
     * define injection
     */
    const menu = getMenuContext();

    /**
     * anchor the menu to a zero-size box at the point
     */
    export function at(x: number, y: number) {
        menu.popper.virtualAnchor = { getBoundingClientRect: () => DOMRect.fromRect({ width: 0, height: 0, x, y }) };
    }
</script>
