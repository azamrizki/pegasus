<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Textarea } from '@/frontend/components/form/controls/textarea';

    /**
     * define types
     */
    type Props = ComponentProps<typeof Textarea>;

    /**
     * define props
     */
    let { value = $bindable(), ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Textarea bind:ref bind:value data-slot="input-group-control" class={['ui-input-group-textarea', className]} {...rest} />
