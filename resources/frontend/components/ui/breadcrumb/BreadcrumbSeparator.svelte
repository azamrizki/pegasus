<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLLiAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props extends HTMLLiAttributes {
        ref?: HTMLLIElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<li bind:this={ref} data-slot="breadcrumb-separator" role="presentation" aria-hidden="true" class={['ui-breadcrumb-separator', className]} {...rest}>
    {#if children}
        {@render children()}
    {:else}
        <Icon name="chevron-right" />
    {/if}
</li>
