<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getSelectGroupContext, hasSelectGroupContext } from '@/frontend/lib/form/controls/select/context';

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
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     *
     * Inside a SelectGroup the label takes the id the group is labelled by.
     */
    const group = hasSelectGroupContext() ? getSelectGroupContext() : null;
</script>

<div bind:this={ref} id={group?.id} data-slot="select-label" class={['ui-select-label', className]} {...rest}>
    {@render children?.()}
</div>
