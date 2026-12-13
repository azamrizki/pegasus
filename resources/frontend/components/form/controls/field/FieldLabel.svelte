<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Label } from '@/frontend/components/form/controls/label';

    /**
     * define types
     */
    type Props = ComponentProps<typeof Label>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<Label bind:ref data-slot="field-label" class={['ui-field-label', 'group/field-label', 'peer/field-label', className]} {...rest}>
    {@render children?.()}
</Label>
