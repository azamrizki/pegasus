<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Button } from '@/frontend/components/ui/button';

    /**
     * define types
     */
    type Props = ComponentProps<typeof Button>;

    /**
     * define props
     */
    let { variant = 'ghost', size = 'icon-xs', ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Button bind:ref data-slot="attachment-action" {variant} {size} class={['ui-attachment-action', className]} {...rest} />
