<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuSeparator } from '@/frontend/components/core/menu';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuSeparator>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<MenuSeparator bind:ref data-slot="dropdown-menu-separator" class={['ui-dropdown-menu-separator', className]} {...rest} />
