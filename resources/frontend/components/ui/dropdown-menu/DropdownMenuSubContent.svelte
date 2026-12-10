<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuSubContent } from '@/frontend/components/core/menu';
    import { menuCssVars } from '@/frontend/components/core/composables/useMenu.svelte';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuSubContent>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<MenuSubContent
    bind:ref
    data-slot="dropdown-menu-sub-content"
    class={['ui-dropdown-menu-sub-content', className]}
    cssVars={menuCssVars('dropdown-menu')}
    {...rest}
/>
