<script lang="ts">
    /**
     * define import
     */
    import type { ToasterProps } from '@/frontend/types/components/ui/sonner';

    import { createSubscriber } from 'svelte/reactivity';
    import { Icon } from '@/frontend/components/ui/icon';

    import Sonner from './Sonner.svelte';

    /**
     * define props
     */
    let { ref = $bindable(null), ...props }: ToasterProps = $props();

    /**
     * define variable
     *
     * shadcn reads the theme from next-themes; here it follows the `dark` class the theme switch puts on
     * <html>, watched with a MutationObserver while the Toaster is mounted.
     */
    const subscribeTheme = createSubscriber((update) => {
        const observer = new MutationObserver(update);
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        return () => observer.disconnect();
    });

    const theme = $derived.by(() => {
        if (typeof document === 'undefined') return 'light';
        subscribeTheme();
        return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
    });
</script>

{#snippet successIcon()}
    <Icon name="circle-check" class="size-4" />
{/snippet}

{#snippet infoIcon()}
    <Icon name="info" class="size-4" />
{/snippet}

{#snippet warningIcon()}
    <Icon name="triangle-exclamation-point" class="size-4" />
{/snippet}

{#snippet errorIcon()}
    <Icon name="octagon-x" class="size-4" />
{/snippet}

{#snippet loadingIcon()}
    <Icon name="loader-circle" class="size-4 animate-spin" />
{/snippet}

<Sonner
    bind:ref
    {theme}
    class="toaster group"
    icons={{ success: successIcon, info: infoIcon, warning: warningIcon, error: errorIcon, loading: loadingIcon }}
    style={[
        '--normal-bg: var(--popover)',
        '--normal-text: var(--popover-foreground)',
        '--normal-border: var(--border)',
        '--border-radius: var(--radius)',
    ].join('; ')}
    {...props}
/>
