<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ClassValue, HTMLAttributes } from 'svelte/elements';
    import type { ResizablePanelSize, ResizableSize } from '@/frontend/lib/core/composables/useResizable.svelte';

    import { getResizableGroupContext } from '@/frontend/lib/ui/resizable/context';

    /**
     * define types
     *
     * react-resizable-panels' Panel. Like the library, `class` and `style` go on the inner content element;
     * the other attributes go on the flex item. Sizes: a number is pixels, a string is a percentage unless it
     * ends in px, rem, em, vh or vw.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'style'> {
        defaultSize?: ResizableSize;
        minSize?: ResizableSize;
        maxSize?: ResizableSize;
        collapsible?: boolean;
        collapsedSize?: ResizableSize;
        onResize?: (size: ResizablePanelSize, id: string, prevSize: ResizablePanelSize | undefined) => void;
        class?: ClassValue;
        style?: string;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultSize,
        minSize = '0%',
        maxSize = '100%',
        collapsible = false,
        collapsedSize = '0%',
        onResize,
        id: idProp,
        style,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const group = getResizableGroupContext();

    /**
     * define variable
     */
    const generatedId = $props.id();
    const id = $derived(idProp ?? generatedId);
    const flexGrow = $derived(group.panelFlexGrow(id));

    /**
     * join the group; size props changing re-register the panel, which re-validates the layout
     */
    function register(element: HTMLDivElement) {
        return group.registerPanel({
            id,
            element,
            constraints: { collapsedSize, collapsible, defaultSize, maxSize, minSize },
            onResize: onResize ? (size, panelId, prevSize) => onResize?.(size, panelId, prevSize) : undefined,
        });
    }
</script>

<div
    bind:this={ref}
    data-slot="resizable-panel"
    {...rest}
    data-panel="true"
    data-testid={id}
    {id}
    style="min-height: 0px; max-height: 100%; height: auto; min-width: 0px; max-width: 100%; width: auto; border: 0px; padding: 0px; margin: 0px; display: flex; flex: {flexGrow} 1 0px; overflow: hidden;"
    style:pointer-events={group.isDragging ? 'none' : undefined}
    {@attach register}
>
    <div class={className} style="max-height: 100%; max-width: 100%; flex-grow: 1; {style ?? ''}">
        {@render children?.()}
    </div>
</div>
