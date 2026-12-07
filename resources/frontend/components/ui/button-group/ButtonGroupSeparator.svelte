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
    let { orientation = 'vertical', ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Separator bind:ref data-slot="button-group-separator" {orientation} class={['ui-button-group-separator', className]} {...rest} />
