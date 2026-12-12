<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getAccordionContext, setAccordionItemContext } from '@/frontend/lib/ui/accordion/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        value: string;
        disabled?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value, disabled = false, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const accordion = getAccordionContext();

    setAccordionItemContext({
        get open() {
            return open;
        },
        get disabled() {
            return isDisabled;
        },
        get triggerId() {
            return `${id}-trigger`;
        },
        get contentId() {
            return `${id}-content`;
        },
        toggle: () => (open ? accordion.onItemClose(value) : accordion.onItemOpen(value)),
    });

    /**
     * define variable
     */
    const id = $props.id();
    const open = $derived(accordion.isOpen(value));
    const isDisabled = $derived(accordion.disabled || disabled);
</script>

<div
    bind:this={ref}
    data-slot="accordion-item"
    data-orientation={accordion.orientation}
    data-state={open ? 'open' : 'closed'}
    data-disabled={isDisabled ? '' : undefined}
    class={['ui-accordion-item', className]}
    {...rest}
>
    {@render children?.()}
</div>
