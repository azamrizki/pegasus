<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Separator } from '@/frontend/components/ui/separator';

    /**
     * define types
     */
    type Props = ComponentProps<typeof Separator>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Separator bind:ref data-slot="item-separator" orientation="horizontal" class={['ui-item-separator', className]} {...rest} />
