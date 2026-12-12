<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { InputGroupButtonSize } from '@/frontend/types/components/form/controls/input-group';

    import { Button } from '@/frontend/components/ui/button';

    /**
     * define types
     */
    type Props = Omit<ComponentProps<typeof Button>, 'size'> & {
        size?: InputGroupButtonSize;
    };

    /**
     * define props
     *
     * The size goes to data-size only, like shadcn: the Button keeps its default size underneath.
     */
    let { type = 'button', variant = 'ghost', size = 'xs', ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<Button bind:ref {type} data-size={size} {variant} class={['ui-input-group-button', className]} {...rest}>
    {@render children?.()}
</Button>
