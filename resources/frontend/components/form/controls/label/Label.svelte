<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLLabelAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLLabelAttributes {
        ref?: HTMLLabelElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, onmousedown, ...rest }: Props = $props();

    /**
     * stop a double click from selecting the label text, like Radix Label does
     */
    function preventTextSelection(event: MouseEvent & { currentTarget: EventTarget & HTMLLabelElement }) {
        onmousedown?.(event);
        const target = event.target as HTMLElement;
        if (target.closest('button, input, select, textarea')) return;
        if (!event.defaultPrevented && event.detail > 1) event.preventDefault();
    }
</script>

<label bind:this={ref} data-slot="label" class={['ui-label', className]} onmousedown={preventTextSelection} {...rest}>
    {@render children?.()}
</label>
