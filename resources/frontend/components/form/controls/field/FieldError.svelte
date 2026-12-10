<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        errors?: Array<{ message?: string } | undefined>;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { errors, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define variable
     *
     * Errors are deduplicated by message, like shadcn; `children` wins over `errors`.
     */
    const uniqueErrors = $derived([...new Map((errors ?? []).map((error) => [error?.message, error])).values()]);
    const messages = $derived(uniqueErrors.map((error) => error?.message).filter((message): message is string => !!message));
    const visible = $derived(!!children || (uniqueErrors.length === 1 ? !!uniqueErrors[0]?.message : uniqueErrors.length > 1));
</script>

{#if visible}
    <div bind:this={ref} role="alert" data-slot="field-error" class={['ui-field-error', className]} {...rest}>
        {#if children}
            {@render children()}
        {:else if uniqueErrors.length === 1}
            {uniqueErrors[0]?.message}
        {:else}
            <ul class="ui-field-error-list">
                {#each messages as message (message)}
                    <li>{message}</li>
                {/each}
            </ul>
        {/if}
    </div>
{/if}
