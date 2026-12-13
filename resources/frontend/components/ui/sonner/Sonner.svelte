<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { HeightT, Offset, Position, ToasterProps, ToastT } from '@/frontend/types/components/ui/sonner';

    import { onMount } from 'svelte';
    import { MediaQuery } from 'svelte/reactivity';

    import SonnerToast from './SonnerToast.svelte';

    import { ToastState } from '@/frontend/lib/ui/sonner/state.svelte';

    /**
     * define props
     *
     * sonner's <Toaster> (markup of 2.0.7, the version ui.shadcn.com ships, with the fixes of 2.0.8: the
     * subscription is made once, an empty hotkey never fires, `customAriaLabel`): a live region with one
     * list per position, expanded on hover and alt+T, fed by the browser-global ToastState.
     */
    let {
        id,
        invert,
        position = 'bottom-right',
        hotkey = ['altKey', 'KeyT'],
        expand,
        closeButton,
        class: className,
        offset,
        mobileOffset,
        theme = 'light',
        richColors,
        duration,
        style,
        visibleToasts = 3,
        toastOptions,
        dir = getDocumentDirection(),
        gap = 14,
        icons,
        customAriaLabel,
        containerAriaLabel = 'Notifications',
        swipeDirections,
        ref = $bindable(null),
    }: ToasterProps = $props();

    /**
     * define variable
     */
    const TOAST_WIDTH = 356;
    const VIEWPORT_OFFSET = '24px';
    const MOBILE_VIEWPORT_OFFSET = '16px';

    let toasts = $state.raw<ToastT[]>([]);
    let heights = $state.raw<HeightT[]>([]);
    let expanded = $state(false);
    let interacting = $state(false);
    let documentHidden = $state(typeof document !== 'undefined' && document.hidden);
    let listRef: HTMLOListElement | null = $state(null);
    let lastFocusedElement: HTMLElement | null = null;
    let isFocusWithin = false;

    const prefersDark = new MediaQuery('(prefers-color-scheme: dark)', false);
    const actualTheme = $derived(theme === 'system' ? (prefersDark.current ? 'dark' : 'light') : theme);
    const filteredToasts = $derived(
        id ? toasts.filter((toast) => toast.toasterId === id) : toasts.filter((toast) => !toast.toasterId),
    );
    const possiblePositions = $derived(
        Array.from(
            new Set<Position>([
                position,
                ...filteredToasts.filter((toast) => toast.position).map((toast) => toast.position as Position),
            ]),
        ),
    );
    const hotkeyLabel = $derived(hotkey.join('+').replace(/Key/g, '').replace(/Digit/g, ''));
    const listStyle = $derived(
        [
            `--front-toast-height: ${heights[0]?.height || 0}px`,
            `--width: ${TOAST_WIDTH}px`,
            `--gap: ${gap}px`,
            style,
            assignOffset(offset, mobileOffset),
        ]
            .filter(Boolean)
            .join('; '),
    );

    /**
     * subscribe to ToastState in the browser; updates are applied a task later, like sonner does
     */
    onMount(() =>
        ToastState.subscribe((toast) => {
            if ('dismiss' in toast && toast.dismiss) {
                requestAnimationFrame(() => {
                    toasts = toasts.map((t) => (t.id === toast.id ? { ...t, delete: true } : t));
                });
                return;
            }
            setTimeout(() => {
                const item = toast as ToastT;
                const index = toasts.findIndex((t) => t.id === item.id);
                toasts =
                    index !== -1
                        ? [...toasts.slice(0, index), { ...toasts[index], ...item }, ...toasts.slice(index + 1)]
                        : [item, ...toasts];
                if (toasts.length <= 1) expanded = false;
            });
        }),
    );

    /**
     * the document's direction, resolving `auto` to the computed one
     */
    function getDocumentDirection(): 'ltr' | 'rtl' {
        if (typeof window === 'undefined' || typeof document === 'undefined') return 'ltr';
        const dirAttribute = document.documentElement.getAttribute('dir');
        if (dirAttribute === 'auto' || !dirAttribute) {
            return window.getComputedStyle(document.documentElement).direction as 'ltr' | 'rtl';
        }
        return dirAttribute as 'ltr' | 'rtl';
    }

    /**
     * the --offset-* and --mobile-offset-* variables for the viewport padding
     */
    function assignOffset(defaultOffset: Offset | undefined, mobile: Offset | undefined): string {
        const styles: string[] = [];
        const sides = ['top', 'right', 'bottom', 'left'] as const;
        [defaultOffset, mobile].forEach((value, index) => {
            const prefix = index === 1 ? '--mobile-offset' : '--offset';
            const defaultValue = index === 1 ? MOBILE_VIEWPORT_OFFSET : VIEWPORT_OFFSET;
            const unit = (v: string | number) => (typeof v === 'number' ? `${v}px` : v);
            sides.forEach((key) => {
                const side = typeof value === 'object' ? (value[key] ?? defaultValue) : (value ?? defaultValue);
                styles.push(`${prefix}-${key}: ${unit(side)}`);
            });
        });
        return styles.join('; ');
    }

    /**
     * drop a toast after its exit; tell ToastState unless it was dismissed through it
     */
    function removeToast(toastToRemove: ToastT) {
        if (!toasts.find((toast) => toast.id === toastToRemove.id)?.delete) ToastState.dismiss(toastToRemove.id);
        toasts = toasts.filter(({ id }) => id !== toastToRemove.id);
        if (toasts.length <= 1) expanded = false;
    }

    /**
     * the toasts report their heights here
     */
    function setHeights(update: (heights: HeightT[]) => HeightT[]) {
        heights = update(heights);
    }

    /**
     * alt+T expands the stack and focuses it; Escape inside collapses it
     */
    function handleKeyDown(event: KeyboardEvent) {
        const isHotkeyPressed =
            hotkey.length > 0 &&
            hotkey.every((key) => (event as unknown as Record<string, unknown>)[key] || event.code === key);
        if (isHotkeyPressed) {
            expanded = true;
            listRef?.focus();
        }
        const focusInside = document.activeElement === listRef || listRef?.contains(document.activeElement);
        if (event.code === 'Escape' && focusInside) expanded = false;
    }

    /**
     * focus goes back to where it was when the last list unmounts
     */
    const restoreFocus: Attachment<HTMLOListElement> = () => () => {
        if (lastFocusedElement) {
            lastFocusedElement.focus({ preventScroll: true });
            lastFocusedElement = null;
            isFocusWithin = false;
        }
    };

    /**
     * remember the element focus came from when it enters the list
     */
    function handleFocusIn(event: FocusEvent) {
        const isNotDismissible = event.target instanceof HTMLElement && event.target.dataset.dismissible === 'false';
        if (isNotDismissible) return;
        if (!isFocusWithin) {
            isFocusWithin = true;
            lastFocusedElement = event.relatedTarget as HTMLElement | null;
        }
    }

    /**
     * focus leaving the list goes back to where it came from
     */
    function handleFocusOut(event: FocusEvent & { currentTarget: EventTarget & HTMLOListElement }) {
        if (isFocusWithin && !event.currentTarget.contains(event.relatedTarget as Node | null)) {
            isFocusWithin = false;
            if (lastFocusedElement) {
                lastFocusedElement.focus({ preventScroll: true });
                lastFocusedElement = null;
            }
        }
    }

    /**
     * a pointer press on a toast pauses the timers until it is released
     */
    function handlePointerDown(event: PointerEvent) {
        const isNotDismissible = event.target instanceof HTMLElement && event.target.dataset.dismissible === 'false';
        if (isNotDismissible) return;
        interacting = true;
    }

    /**
     * leaving the list collapses it, unless a swipe is in progress
     */
    function handleMouseLeave() {
        if (!interacting) expanded = false;
    }
</script>

<svelte:document onkeydown={handleKeyDown} onvisibilitychange={() => (documentHidden = document.hidden)} />

<section
    bind:this={ref}
    aria-label={customAriaLabel ?? `${containerAriaLabel} ${hotkeyLabel}`}
    tabindex="-1"
    aria-live="polite"
    aria-relevant="additions text"
    aria-atomic="false"
>
    {#each possiblePositions as listPosition, positionIndex (listPosition)}
        {#if filteredToasts.length}
            {@const [y, x] = listPosition.split('-')}
            {@const listToasts = filteredToasts.filter(
                (toast) => (!toast.position && positionIndex === 0) || toast.position === listPosition,
            )}
            <!-- svelte-ignore a11y_no_noninteractive_element_interactions -->
            <ol
                bind:this={listRef}
                dir={dir === 'auto' ? getDocumentDirection() : dir}
                tabindex="-1"
                class={className}
                data-sonner-toaster="true"
                data-sonner-theme={actualTheme}
                data-y-position={y}
                data-x-position={x}
                style={listStyle}
                onfocusout={handleFocusOut}
                onfocusin={handleFocusIn}
                onmouseenter={() => (expanded = true)}
                onmousemove={() => (expanded = true)}
                onmouseleave={handleMouseLeave}
                ondragend={() => (expanded = false)}
                onpointerdown={handlePointerDown}
                onpointerup={() => (interacting = false)}
                {@attach restoreFocus}
            >
                {#each listToasts as toast, index (toast.id)}
                    <SonnerToast
                        {icons}
                        {index}
                        {toast}
                        defaultRichColors={richColors}
                        duration={toastOptions?.duration ?? duration}
                        className={toastOptions?.className}
                        descriptionClassName={toastOptions?.descriptionClassName}
                        {invert}
                        {visibleToasts}
                        closeButton={toastOptions?.closeButton ?? closeButton}
                        {interacting}
                        {documentHidden}
                        position={listPosition}
                        style={toastOptions?.style}
                        unstyled={toastOptions?.unstyled}
                        classNames={toastOptions?.classNames}
                        cancelButtonStyle={toastOptions?.cancelButtonStyle}
                        actionButtonStyle={toastOptions?.actionButtonStyle}
                        closeButtonAriaLabel={toastOptions?.closeButtonAriaLabel}
                        {removeToast}
                        toasts={filteredToasts.filter((t) => t.position == toast.position)}
                        heights={heights.filter((h) => h.position == toast.position)}
                        {setHeights}
                        expandByDefault={expand}
                        {gap}
                        {expanded}
                        {swipeDirections}
                    />
                {/each}
            </ol>
        {/if}
    {/each}
</section>
