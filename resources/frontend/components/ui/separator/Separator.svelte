<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        orientation?: 'horizontal' | 'vertical';
        decorative?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { orientation = 'horizontal', decorative = true, ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<div
    bind:this={ref}
    data-slot="separator"
    data-orientation={orientation}
    role={decorative ? 'none' : 'separator'}
    aria-orientation={!decorative && orientation === 'vertical' ? 'vertical' : undefined}
    class={['ui-separator', className]}
    {...rest}
></div>
