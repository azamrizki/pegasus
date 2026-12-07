<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuSubTrigger } from '@/frontend/components/core/menu';
    import { Icon } from '@/frontend/components/ui/icon';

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

<MenuSubTrigger bind:ref data-radix-menubar-subtrigger="" data-slot="menubar-sub-trigger" data-inset={inset} class={['ui-menubar-sub-trigger', className]} {...rest}>
    {@render children?.()}
    <Icon name="chevron-right" class="ml-auto h-4 w-4" />
</MenuSubTrigger>
