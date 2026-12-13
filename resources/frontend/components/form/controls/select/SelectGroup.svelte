<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { setSelectGroupContext } from '@/frontend/lib/form/controls/select/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), children, ...rest }: Props = $props();

    /**
     * define variable
     *
     * The group is labelled by its SelectLabel, which takes this id.
     */
    const id = $props.id();

    /**
     * define injection
     */
    setSelectGroupContext({ id });
</script>

<div bind:this={ref} role="group" aria-labelledby={id} data-slot="select-group" {...rest}>
    {@render children?.()}
</div>
