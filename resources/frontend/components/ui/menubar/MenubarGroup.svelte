<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuGroup } from '@/frontend/components/core/menu';

    /**
     * define types
     */
    type Props = ComponentProps<typeof MenuGroup>;

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<MenuGroup bind:ref data-slot="menubar-group" class={['ui-menubar-group', className]} {...rest} />
