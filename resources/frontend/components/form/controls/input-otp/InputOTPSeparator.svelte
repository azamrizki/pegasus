<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'children'> {
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), ...rest }: Props = $props();
</script>

<div bind:this={ref} data-slot="input-otp-separator" role="separator" {...rest}>
    <Icon name="minus" />
</div>
