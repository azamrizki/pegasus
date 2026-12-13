<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';
    import type { MenuItemVariant } from '@/frontend/types/components/ui/dropdown-menu';

    import { MenuItem } from '@/frontend/components/core/menu';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuItem> & {
        inset?: boolean;
        variant?: MenuItemVariant;
    };

    /**
     * define props
     */
    let { ref = $bindable(null), inset, variant = 'default', class: className, ...rest }: Props = $props();
</script>

<MenuItem bind:ref data-slot="dropdown-menu-item" data-inset={inset} data-variant={variant} class={['ui-dropdown-menu-item', className]} {...rest} />
