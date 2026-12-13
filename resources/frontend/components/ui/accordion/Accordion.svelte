<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { AccordionOrientation } from '@/frontend/lib/ui/accordion/context';

    import { useDirection } from '@/frontend/components/ui/direction';
    import { setAccordionContext } from '@/frontend/lib/ui/accordion/context';

    /**
     * define types
     *
     * `type="single"` holds one value ('' when none is open) and only closes the open item when `collapsible`;
     * `type="multiple"` holds an array.
     */
    interface BaseProps extends Omit<HTMLAttributes<HTMLDivElement>, 'dir'> {
        disabled?: boolean;
        dir?: Direction;
        orientation?: AccordionOrientation;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    interface SingleProps extends BaseProps {
        type: 'single';
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
        collapsible?: boolean;
    }

    interface MultipleProps extends BaseProps {
        type: 'multiple';
        value?: string[];
        defaultValue?: string[];
        onValueChange?: (value: string[]) => void;
        collapsible?: never;
    }

    type Props = SingleProps | MultipleProps;

    /**
     * define props
     */
    let {
        type,
        defaultValue,
        value = $bindable(defaultValue ?? (type === 'multiple' ? [] : '')),
        onValueChange,
        collapsible = false,
        disabled = false,
        dir,
        orientation = 'vertical',
        ref = $bindable(null),
        class: className,
        children,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define initialization
     */
    const direction = useDirection();

    /**
     * define variable
     */
    const triggers: HTMLButtonElement[] = [];
    const openValues = $derived(Array.isArray(value) ? value : value ? [value] : []);

    /**
     * define injection
     */
    setAccordionContext({
        get collapsible() {
            return type === 'multiple' || collapsible;
        },
        get disabled() {
            return disabled;
        },
        get orientation() {
            return orientation;
        },
        get dir() {
            return dir ?? direction.current;
        },
        isOpen: (item) => openValues.includes(item),
        onItemOpen: (item) => setValue(type === 'multiple' ? [...openValues, item] : item),
        onItemClose: (item) => {
            if (type === 'multiple') setValue(openValues.filter((open) => open !== item));
            else if (collapsible) setValue('');
        },
        registerTrigger: (node) => {
            triggers.push(node);
            return () => triggers.splice(triggers.indexOf(node), 1);
        },
    });

    /**
     * set the value and notify the caller
     */
    function setValue(next: string | string[]) {
        value = next;
        (onValueChange as ((value: string | string[]) => void) | undefined)?.(next);
    }

    /**
     * Arrow keys along the orientation move to the previous/next enabled trigger (wrapping), Home/End to the
     * first/last; Radix handles this on the root for every trigger.
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || disabled) return;
        if (!['Home', 'End', 'ArrowDown', 'ArrowUp', 'ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        const enabled = triggers.filter((node) => !node.disabled).sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
        const index = enabled.indexOf(event.target as HTMLButtonElement);
        if (index === -1) return;
        event.preventDefault();
        const last = enabled.length - 1;
        const ltr = (dir ?? direction.current) === 'ltr';
        const next = index === last ? 0 : index + 1;
        const prev = index === 0 ? last : index - 1;
        let target = index;
        if (event.key === 'Home') target = 0;
        else if (event.key === 'End') target = last;
        else if (orientation === 'horizontal' && event.key === 'ArrowRight') target = ltr ? next : prev;
        else if (orientation === 'horizontal' && event.key === 'ArrowLeft') target = ltr ? prev : next;
        else if (orientation === 'vertical' && event.key === 'ArrowDown') target = next;
        else if (orientation === 'vertical' && event.key === 'ArrowUp') target = prev;
        enabled[target].focus();
    }
</script>

<div bind:this={ref} data-slot="accordion" data-orientation={orientation} class={['ui-accordion', className]} {...rest} onkeydown={handleKeydown}>
    {@render children?.()}
</div>
