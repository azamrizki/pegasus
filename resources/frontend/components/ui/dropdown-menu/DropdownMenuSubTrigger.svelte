<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuSubTrigger } from '@/components/core/menu';
    import { Icon } from '@/components/ui/icon';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuSubTrigger> & {
        inset?: boolean;
    };

    /**
     * define props
     */
    let { ref = $bindable(null), inset, class: className, children, ...rest }: Props = $props();
</script>

<MenuSubTrigger bind:ref data-slot="dropdown-menu-sub-trigger" data-inset={inset} class={['ui-dropdown-menu-sub-trigger', className]} {...rest}>
    {@render children?.()}
    <Icon name="chevron-right" class="ml-auto size-4" />
</MenuSubTrigger>
