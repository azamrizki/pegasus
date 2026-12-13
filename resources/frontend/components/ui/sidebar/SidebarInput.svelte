<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { Input } from '@/frontend/components/form/controls/input';

    /**
     * define types
     *
     * shadcn's SidebarInput: a compact Input on the page background.
     */
    type Props = ComponentProps<typeof Input>;

    /**
     * define props
     */
    let { value = $bindable(), ref = $bindable(null), class: className, ...rest }: Props = $props();
</script>

<Input bind:value bind:ref data-slot="sidebar-input" data-sidebar="input" class={['ui-sidebar-input', className]} {...rest} />
