<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuCheckboxItem, MenuItemIndicator } from '@/frontend/components/core/menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     *
     * `checked` is bindable (React: `checked` + `onCheckedChange`).
     */
    type Props = ComponentProps<typeof MenuCheckboxItem>;

    /**
     * define props
     */
    let { ref = $bindable(null), checked = $bindable(false), class: className, children, ...rest }: Props = $props();
</script>

<MenuCheckboxItem bind:ref bind:checked data-slot="dropdown-menu-checkbox-item" class={['ui-dropdown-menu-checkbox-item', className]} {...rest}>
    <span class="ui-dropdown-menu-item-indicator">
        <MenuItemIndicator>
            <Icon name="check" class="size-4" />
        </MenuItemIndicator>
    </span>
    {@render children?.()}
</MenuCheckboxItem>
