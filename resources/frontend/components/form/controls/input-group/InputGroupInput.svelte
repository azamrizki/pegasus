<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Input } from '@/frontend/components/form/controls/input';

    /**
     * define types
     */
    type Props = ComponentProps<typeof Input>;

    /**
     * define props
     */
    let { value = $bindable(), ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Input bind:ref bind:value data-slot="input-group-control" class={['ui-input-group-input', className]} {...rest} />
