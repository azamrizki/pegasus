<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getAvatarContext } from '@/frontend/lib/ui/avatar/context';

    /**
     * define types
     *
     * `delayMs` holds the fallback back for that long, so fast-loading images don't flash it.
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        delayMs?: number;
        ref?: HTMLSpanElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { delayMs, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const avatar = getAvatarContext();

    /**
     * define variable
     */
    let delayElapsed = $state(false);
    const canRender = $derived(delayMs === undefined || delayElapsed);

    /**
     * define effect
     *
     * A timer is external to the component tree, so the delay is started here (Radix does the same).
     */
    $effect(() => {
        if (delayMs === undefined) return;
        const timer = setTimeout(() => (delayElapsed = true), delayMs);
        return () => clearTimeout(timer);
    });
</script>

{#if canRender && avatar.status !== 'loaded'}
    <span bind:this={ref} data-slot="avatar-fallback" class={['ui-avatar-fallback', className]} {...rest}>
        {@render children?.()}
    </span>
{/if}
