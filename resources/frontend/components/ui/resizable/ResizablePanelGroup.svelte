<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { ResizableLayout, ResizableOrientation } from '@/frontend/lib/core/composables/useResizable.svelte';

    import { ResizableGroup } from '@/frontend/lib/core/composables/useResizable.svelte';
    import { setResizableGroupContext } from '@/frontend/lib/ui/resizable/context';

    /**
     * define types
     *
     * react-resizable-panels' Group: `defaultLayout` maps panel ids to percentages; `onLayoutChange` fires while
     * dragging, `onLayoutChanged` once the pointer or key is released.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'style'> {
        orientation?: ResizableOrientation;
        defaultLayout?: ResizableLayout;
        disabled?: boolean;
        disableCursor?: boolean;
        resizeTargetMinimumSize?: { coarse: number; fine: number };
        onLayoutChange?: (layout: ResizableLayout) => void;
        onLayoutChanged?: (layout: ResizableLayout) => void;
        style?: string;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        orientation = 'horizontal',
        defaultLayout,
        disabled = false,
        disableCursor = false,
        resizeTargetMinimumSize = { coarse: 20, fine: 10 },
        onLayoutChange,
        onLayoutChanged,
        id: idProp,
        style,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define variable
     */
    const generatedId = $props.id();
    const id = $derived(idProp ?? generatedId);

    /**
     * define initialization
     */
    const group = new ResizableGroup({
        get id() {
            return id;
        },
        orientation: () => orientation,
        disabled: () => disabled,
        disableCursor: () => disableCursor,
        defaultLayout: () => defaultLayout,
        resizeTargetMinimumSize: () => resizeTargetMinimumSize,
        onLayoutChange: (layout) => onLayoutChange?.(layout),
        onLayoutChanged: (layout) => onLayoutChanged?.(layout),
    });

    /**
     * define injection
     */
    setResizableGroupContext(group);
</script>

<div
    bind:this={ref}
    data-slot="resizable-panel-group"
    class={['ui-resizable-panel-group', className]}
    {...rest}
    data-group="true"
    data-testid={id}
    {id}
    style="height: 100%; width: 100%; overflow: hidden; {style ?? ''}; display: flex; flex-direction: {orientation === 'horizontal' ? 'row' : 'column'}; flex-wrap: nowrap;"
    {@attach group.attach}
>
    {@render children?.()}
</div>
