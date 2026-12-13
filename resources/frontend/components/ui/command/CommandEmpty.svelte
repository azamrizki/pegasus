<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCommandContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     *
     * Renders only while the search shows no item.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const command = getCommandContext();
</script>

{#if command.filteredCount === 0}
    <div bind:this={ref} data-slot="command-empty" class={['ui-command-empty', className]} {...rest} {...{ 'cmdk-empty': '' }} role="presentation">
        {@render children?.()}
    </div>
{/if}
