<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { InputGroupAddonAlign } from '@/frontend/types/components/form/controls/input-group';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        align?: InputGroupAddonAlign;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     *
     * A consumer `onclick` replaces the focus handler, like spreading props after onClick in shadcn.
     */
    let { align = 'inline-start', ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * focus the group's input when the addon is clicked, unless the click hit one of its buttons
     */
    function focusInput(event: MouseEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        if ((event.target as HTMLElement).closest('button')) return;
        event.currentTarget.parentElement?.querySelector('input')?.focus();
    }
</script>

<!-- svelte-ignore a11y_click_events_have_key_events, a11y_no_noninteractive_element_interactions -->
<div bind:this={ref} role="group" data-slot="input-group-addon" data-align={align} class={['ui-input-group-addon', className]} onclick={focusInput} {...rest}>
    {@render children?.()}
</div>
