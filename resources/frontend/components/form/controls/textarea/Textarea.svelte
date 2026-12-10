<script lang="ts">
    /**
     * define import
     */
    import type { HTMLTextareaAttributes } from 'svelte/elements';

    /**
     * define types
     */
    interface Props extends HTMLTextareaAttributes {
        ref?: HTMLTextAreaElement | null;
    }

    /**
     * define props
     */
    let { value = $bindable(), ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<textarea bind:this={ref} bind:value data-slot="textarea" class={['ui-textarea', className]} {...rest}></textarea>
