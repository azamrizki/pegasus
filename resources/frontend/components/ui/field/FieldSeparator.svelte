<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { Separator } from '@/frontend/components/ui/separator';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="field-separator" data-content={!!children} class={['ui-field-separator', className]} {...rest}>
    <Separator />
    {#if children}
        <span class="ui-field-separator-content" data-slot="field-separator-content">
            {@render children()}
        </span>
    {/if}
</div>
