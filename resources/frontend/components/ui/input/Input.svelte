<script lang="ts">
    /**
     * define import
     */
    import type { HTMLInputAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends Omit<HTMLInputAttributes, 'files'> {
        ref?: HTMLInputElement | null;
        files?: FileList | null;
    }

    /**
     * define props
     */
    let { type, value = $bindable(), files = $bindable(), ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

{#if type === 'file'}
    <input bind:this={ref} bind:files data-slot="input" type="file" class={['ui-input', className]} {...rest} />
{:else}
    <input bind:this={ref} bind:value data-slot="input" {type} class={['ui-input', className]} {...rest} />
{/if}
