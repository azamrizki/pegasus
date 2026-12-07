<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLSpanElement> {
        ref?: HTMLSpanElement | null;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<span bind:this={ref} data-slot="breadcrumb-ellipsis" role="presentation" aria-hidden="true" class={['ui-breadcrumb-ellipsis', className]} {...rest}>
    <Icon name="ellipsis" class="size-4" />
    <span class="sr-only">More</span>
</span>
