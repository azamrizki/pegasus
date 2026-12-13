<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { PointerDownOutsideEvent } from '@/frontend/lib/core/composables/useDismissableLayer.svelte';
    import type { Align, Side } from '@/frontend/lib/core/composables/usePopper.svelte';
    import type { SelectPosition } from '@/frontend/types/components/form/controls/select';

    import { usePresence } from '@/frontend/lib/core/composables/usePresence.svelte';

    import { Portal } from '@/frontend/components/core';

    import { getSelectContext, setSelectContentContext } from '@/frontend/lib/form/controls/select/context';

    import SelectContentImpl from './SelectContentImpl.svelte';
    import SelectScrollDownButton from './SelectScrollDownButton.svelte';
    import SelectScrollUpButton from './SelectScrollUpButton.svelte';
    import SelectViewport from './SelectViewport.svelte';

    /**
     * define types
     *
     * shadcn's SelectContent: Radix's Portal + Content with the scroll buttons around the viewport.
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        position?: SelectPosition;
        side?: Side;
        sideOffset?: number;
        align?: Align;
        alignOffset?: number;
        avoidCollisions?: boolean;
        collisionPadding?: number | Partial<Record<Side, number>>;
        sticky?: 'partial' | 'always';
        hideWhenDetached?: boolean;
        forceMount?: boolean;
        onCloseAutoFocus?: (event: Event) => void;
        onEscapeKeyDown?: (event: KeyboardEvent) => void;
        onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        position = 'item-aligned',
        align = 'center',
        forceMount = false,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const select = getSelectContext();

    /**
     * define initialization
     */
    const presence = usePresence(() => forceMount || select.open);

    /**
     * define variable
     *
     * While the content isn't present, Radix keeps the items mounted in a detached fragment, so the
     * trigger can show the selected text, typeahead works on the closed trigger and the native <select>
     * has its options. `fragment` is that detached node (none during SSR).
     */
    const fragment = globalThis.document?.createElement('div');

    /**
     * define injection
     *
     * The detached copy gets an inert content context; SelectContentImpl provides the real one.
     */
    setSelectContentContext({
        mounted: false,
        get position() {
            return position;
        },
        content: null,
        viewport: null,
        selectedItem: undefined,
        isPositioned: false,
        search: '',
        contentWrapper: null,
        shouldExpandOnScroll: false,
        setViewport: () => {},
        registerScrollButton: () => () => {},
        onScrollButtonChange: () => {},
        onItemLeave: () => {},
    });
</script>

{#if presence.isPresent}
    <Portal>
        <SelectContentImpl
            bind:ref
            {position}
            {align}
            {presence}
            data-slot="select-content"
            data-position={position}
            class={['ui-select-content', className]}
            {...rest}
        >
            <SelectScrollUpButton />
            <SelectViewport class={['ui-select-viewport']} data-position={position}>
                {@render children?.()}
            </SelectViewport>
            <SelectScrollDownButton />
        </SelectContentImpl>
    </Portal>
{:else}
    <Portal to={fragment}>
        <div>{@render children?.()}</div>
    </Portal>
{/if}
