<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLSelectAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props extends Omit<HTMLSelectAttributes, 'size'> {
        size?: 'sm' | 'default';
        ref?: HTMLSelectElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { size = 'default', value = $bindable(), ref = $bindable(null), class: className, children, ...rest }: Props = $props();
</script>

<div class="ui-native-select-wrapper group/native-select" data-slot="native-select-wrapper">
    <select bind:this={ref} bind:value data-slot="native-select" data-size={size} class={['ui-native-select', className]} {...rest}>
        {@render children?.()}
    </select>
    <Icon name="chevron-down" class="ui-native-select-icon" aria-hidden="true" data-slot="native-select-icon" />
</div>
