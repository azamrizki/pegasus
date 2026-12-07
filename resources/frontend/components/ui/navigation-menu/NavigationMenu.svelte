<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { Orientation } from '@/frontend/composables/useRovingFocus.svelte';
    import type { NavigationMenuTrigger, NavigationMenuViewportContent } from './context';

    import { onDestroy, untrack } from 'svelte';
    import { SvelteMap } from 'svelte/reactivity';
    import { useDirection } from '@/frontend/components/ui/direction';

    import NavigationMenuViewport from './NavigationMenuViewport.svelte';

    import { setNavigationMenuContext } from './context';

    /**
     * define types
     *
     * Radix's NavigationMenu.Root (the `<nav>`) plus shadcn's `viewport` switch: with `viewport={false}` each
     * content renders under its own item instead of in the shared Viewport.
     */
    interface Props extends HTMLAttributes<HTMLElement> {
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
        delayDuration?: number;
        skipDelayDuration?: number;
        orientation?: Orientation;
        dir?: Direction;
        viewport?: boolean;
        ref?: HTMLElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultValue = '',
        value = $bindable(defaultValue),
        onValueChange,
        delayDuration = 200,
        skipDelayDuration = 300,
        orientation = 'horizontal',
        dir,
        viewport = true,
        ref = $bindable(null),
        class: className,
        children,
        ...rest
    }: Props = $props();

    /**
     * define initialization
     */
    const direction = useDirection();

    /**
     * define variable
     *
     * Timers and the open delay only matter to event handlers, so they are plain variables.
     */
    const baseId = $props.id();
    const resolvedDir = $derived(dir ?? direction.current);
    const viewportContent = new SvelteMap<string, NavigationMenuViewportContent>();
    let triggers = $state.raw<NavigationMenuTrigger[]>([]);
    let hasViewport = $state(false);
    let viewportNode = $state.raw<HTMLElement | null>(null);
    let indicatorTrack = $state.raw<HTMLElement | null>(null);
    let openTimer = 0;
    let closeTimer = 0;
    let skipDelayTimer = 0;
    let isOpenDelayed = true;

    /** React's usePrevious: the value before the last change */
    let tracked = { current: untrack(() => value), previous: untrack(() => value) };
    const previousValue = $derived.by(() => {
        if (tracked.current !== value) tracked = { current: value, previous: tracked.current };
        return tracked.previous;
    });

    onDestroy(() => {
        window.clearTimeout(openTimer);
        window.clearTimeout(closeTimer);
        window.clearTimeout(skipDelayTimer);
    });

    /**
     * change the open item; opening skips the hover delay until `skipDelayDuration` after the next close
     */
    function setValue(next: string) {
        if (next === value) return;
        value = next;
        window.clearTimeout(skipDelayTimer);
        if (next !== '') {
            if (skipDelayDuration > 0) isOpenDelayed = false;
        } else {
            skipDelayTimer = window.setTimeout(() => (isOpenDelayed = true), skipDelayDuration);
        }
        onValueChange?.(next);
    }

    /**
     * close shortly after the pointer left, so it can travel from a trigger to its content
     */
    function startCloseTimer() {
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => setValue(''), 150);
    }

    /**
     * open an item now
     */
    function handleOpen(itemValue: string) {
        window.clearTimeout(closeTimer);
        setValue(itemValue);
    }

    /**
     * open an item after `delayDuration`, or keep the already open one
     */
    function handleDelayedOpen(itemValue: string) {
        if (value === itemValue) {
            window.clearTimeout(closeTimer);
        } else {
            openTimer = window.setTimeout(() => {
                window.clearTimeout(closeTimer);
                setValue(itemValue);
            }, delayDuration);
        }
    }

    /**
     * define injection
     */
    setNavigationMenuContext({
        get value() {
            return value;
        },
        get previousValue() {
            return previousValue;
        },
        baseId,
        get dir() {
            return resolvedDir;
        },
        get orientation() {
            return orientation;
        },
        get root() {
            return ref;
        },
        get hasViewport() {
            return hasViewport;
        },
        set hasViewport(next) {
            hasViewport = next;
        },
        get viewport() {
            return viewportNode;
        },
        set viewport(node) {
            viewportNode = node;
        },
        get indicatorTrack() {
            return indicatorTrack;
        },
        set indicatorTrack(node) {
            indicatorTrack = node;
        },
        viewportContent,
        getTriggers: () =>
            [...triggers].sort((a, b) =>
                a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1,
            ),
        registerTrigger: (trigger) => {
            untrack(() => (triggers = [...triggers, trigger]));
            return () => untrack(() => (triggers = triggers.filter((other) => other !== trigger)));
        },
        onTriggerEnter: (itemValue) => {
            window.clearTimeout(openTimer);
            if (isOpenDelayed) handleDelayedOpen(itemValue);
            else handleOpen(itemValue);
        },
        onTriggerLeave: () => {
            window.clearTimeout(openTimer);
            startCloseTimer();
        },
        onContentEnter: () => window.clearTimeout(closeTimer),
        onContentLeave: startCloseTimer,
        onItemSelect: (itemValue) => setValue(value === itemValue ? '' : itemValue),
        onItemDismiss: () => setValue(''),
    });
</script>

<nav
    bind:this={ref}
    aria-label="Main"
    data-orientation={orientation}
    dir={resolvedDir}
    data-slot="navigation-menu"
    data-viewport={String(viewport)}
    class={['ui-navigation-menu', 'group/navigation-menu', className]}
    {...rest}
>
    {@render children?.()}
    {#if viewport}
        <NavigationMenuViewport />
    {/if}
</nav>
