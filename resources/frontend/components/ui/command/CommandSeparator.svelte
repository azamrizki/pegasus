<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCommandContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     *
     * Hidden while searching, unless `alwaysRender`.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        alwaysRender?: boolean;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { alwaysRender = false, ref = $bindable(null), class: className, ...rest }: Props = $props();

    /**
     * define injection
     */
    const command = getCommandContext();
</script>

{#if alwaysRender || !command.search}
    <div bind:this={ref} data-slot="command-separator" class={['ui-command-separator', className]} {...rest} {...{ 'cmdk-separator': '' }} role="separator"></div>
{/if}
