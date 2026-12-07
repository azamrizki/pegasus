<script lang="ts">
    /**
     * define import
     */
    import type { ComponentProps } from 'svelte';

    import { MenuRadioGroup } from '@/frontend/components/core/menu';

    /**
     * define types
     *
     * `value` is bindable (React: `value` + `onValueChange`).
     */
    type Props = ComponentProps<typeof MenuRadioGroup>;

    /**
     * define props
     */
    let { ref = $bindable(null), value = $bindable(), class: className, ...rest }: Props = $props();
</script>

<MenuRadioGroup bind:ref bind:value data-slot="context-menu-radio-group" class={['ui-context-menu-radio-group', className]} {...rest} />
