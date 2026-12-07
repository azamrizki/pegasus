<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuLabel } from '@/frontend/components/core/menu';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuLabel> & {
        inset?: boolean;
    };

    /**
     * define props
     */
    let { ref = $bindable(null), inset, class: className, ...rest }: Props = $props();
</script>

<MenuLabel bind:ref data-slot="dropdown-menu-label" data-inset={inset} class={['ui-dropdown-menu-label', className]} {...rest} />
