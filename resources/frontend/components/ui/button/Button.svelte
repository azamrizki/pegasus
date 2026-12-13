<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAnchorAttributes, HTMLButtonAttributes } from 'svelte/elements';
    import type { ButtonVariant, ButtonSize } from '@/frontend/types/components/ui/button';

    /**
     * define types
     *
     * `href` renders an anchor, which replaces shadcn's `asChild` + <Link> pattern.
     */
    type Props = (HTMLButtonAttributes & HTMLAnchorAttributes) & {
        variant?: ButtonVariant;
        size?: ButtonSize;
        href?: string;
        ref?: HTMLElement | null;
        children?: Snippet;
    };

    /**
     * define props
     */
    let { variant = 'default', size = 'default', href, type, disabled, ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

{#if href}
    <a
        bind:this={ref}
        data-slot="button"
        data-variant={variant}
        data-size={size}
        class={['ui-button', className]}
        href={disabled ? undefined : href}
        aria-disabled={disabled || undefined}
        role={disabled ? 'link' : undefined}
        tabindex={disabled ? -1 : undefined}
        {...rest}
    >
        {@render children?.()}
    </a>
{:else}
    <button bind:this={ref} data-slot="button" data-variant={variant} data-size={size} class={['ui-button', className]} {type} {disabled} {...rest}>
        {@render children?.()}
    </button>
{/if}
