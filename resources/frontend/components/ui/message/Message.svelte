<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { MessageAlign } from '@/frontend/types/components/ui/message';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        align?: MessageAlign;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { align = 'start', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="message" data-align={align} class={['ui-message', 'group/message', className]} {...rest}>
    {@render children?.()}
</div>
