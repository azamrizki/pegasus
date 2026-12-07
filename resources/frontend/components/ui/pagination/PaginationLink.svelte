<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAnchorAttributes } from 'svelte/elements';
    import type { ButtonSize } from '@/frontend/components/ui/button';

    /**
     * define types
     *
     * Styled by the Button CSS (`.ui-button` + data-variant / data-size), as shadcn does with buttonVariants().
     */
    interface Props extends HTMLAnchorAttributes {
        isActive?: boolean;
        size?: ButtonSize;
        ref?: HTMLAnchorElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { isActive, size = 'icon', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<a
    bind:this={ref}
    aria-current={isActive ? 'page' : undefined}
    data-slot="pagination-link"
    data-active={isActive}
    data-variant={isActive ? 'outline' : 'ghost'}
    data-size={size}
    class={['ui-button', className]}
    {...rest}
>
    {@render children?.()}
</a>
