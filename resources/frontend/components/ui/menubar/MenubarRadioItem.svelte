<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuItemIndicator, MenuRadioItem } from '@/frontend/components/core/menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuRadioItem>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<MenuRadioItem bind:ref data-slot="menubar-radio-item" class={['ui-menubar-radio-item', className]} {...rest}>
    <span class="ui-menubar-item-indicator">
        <MenuItemIndicator>
            <Icon name="circle" class="size-2 fill-current" />
        </MenuItemIndicator>
    </span>
    {@render children?.()}
</MenuRadioItem>
