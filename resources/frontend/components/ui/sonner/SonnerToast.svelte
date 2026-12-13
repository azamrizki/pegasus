<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type {
        Action,
        HeightT,
        Position,
        SwipeDirection,
        ToastClassnames,
        ToastContent,
        ToastIcons,
        ToastT,
    } from '@/frontend/types/components/ui/sonner';

    import { onMount, untrack } from 'svelte';

    /**
     * define types
     *
     * One toast of sonner's Toaster (markup of 2.0.7, the version ui.shadcn.com ships, with the fixes of
     * 2.0.8: `classNames.default` only for untyped toasts, a swipe only dismisses in an allowed direction,
     * a loading toast keeps its custom icon): same <li> and data attributes, the same timers, height
     * bookkeeping and swipe handling.
     */
    interface Props {
        toast: ToastT;
        toasts: ToastT[];
        index: number;
        expanded: boolean;
        interacting: boolean;
        documentHidden: boolean;
        heights: HeightT[];
        setHeights: (update: (heights: HeightT[]) => HeightT[]) => void;
        removeToast: (toast: ToastT) => void;
        position: Position;
        gap: number;
        visibleToasts: number;
        expandByDefault?: boolean;
        invert?: boolean;
        defaultRichColors?: boolean;
        closeButton?: boolean;
        duration?: number;
        style?: string;
        cancelButtonStyle?: string;
        actionButtonStyle?: string;
        className?: string;
        descriptionClassName?: string;
        unstyled?: boolean;
        classNames?: ToastClassnames;
        icons?: ToastIcons;
        closeButtonAriaLabel?: string;
        swipeDirections?: SwipeDirection[];
    }

    /**
     * define props
     */
    let {
        toast,
        toasts,
        index,
        expanded,
        interacting,
        documentHidden,
        heights,
        setHeights,
        removeToast,
        position,
        gap,
        visibleToasts,
        expandByDefault,
        invert: toasterInvert,
        defaultRichColors,
        closeButton: closeButtonFromToaster,
        duration: durationFromToaster,
        style,
        cancelButtonStyle,
        actionButtonStyle,
        className = '',
        descriptionClassName = '',
        unstyled,
        classNames,
        icons,
        closeButtonAriaLabel = 'Close toast',
        swipeDirections: swipeDirectionsProp,
    }: Props = $props();

    /**
     * define variable
     */
    const TOAST_LIFETIME = 4000;
    const SWIPE_THRESHOLD = 45;
    const TIME_BEFORE_UNMOUNT = 200;
    const bars = Array.from({ length: 12 }, (_, bar) => bar);

    let toastRef: HTMLLIElement | null = $state(null);
    let swipeDirection: 'x' | 'y' | null = $state(null);
    let swipeOutDirection: 'left' | 'right' | 'up' | 'down' | null = $state(null);
    let mounted = $state(false);
    let removed = $state(false);
    let swiping = $state(false);
    let swipeOut = $state(false);
    let isSwiped = $state(false);
    let offsetBeforeRemove = $state(0);
    let initialHeight = $state(0);

    let remainingTime = untrack(() => toast.duration || durationFromToaster || TOAST_LIFETIME);
    let dragStartTime: Date | null = null;
    let closeTimerStartTime = 0;
    let lastCloseTimerStartTime = 0;
    let pointerStart: { x: number; y: number } | null = null;

    const isFront = $derived(index === 0);
    const isVisible = $derived(index + 1 <= visibleToasts);
    const toastType = $derived(toast.type);
    const toastTypeKey = $derived(toastType ?? 'default');
    const dismissible = $derived(toast.dismissible !== false);
    const heightIndex = $derived(heights.findIndex((height) => height.toastId === toast.id) || 0);
    const closeButton = $derived(toast.closeButton ?? closeButtonFromToaster);
    const duration = $derived(toast.duration || durationFromToaster || TOAST_LIFETIME);
    const yPosition = $derived(position.split('-')[0]);
    const xPosition = $derived(position.split('-')[1]);
    const toastsHeightBefore = $derived(
        heights.reduce((prev, curr, reducerIndex) => (reducerIndex >= heightIndex ? prev : prev + curr.height), 0),
    );
    const swipeDirections = $derived(swipeDirectionsProp ?? getDefaultSwipeDirections(position));
    const invert = $derived(toast.invert || toasterInvert);
    const disabled = $derived(toastType === 'loading');
    const offset = $derived(heightIndex * gap + toastsHeightBefore);
    const icon = $derived(toast.icon || icons?.[toastType as keyof ToastIcons] || getAsset(toastType));
    const showIcon = $derived(
        !!(toastType || toast.icon || toast.promise) &&
            toast.icon !== null &&
            (icons?.[toastType as keyof ToastIcons] !== null || !!toast.icon),
    );
    const toastClass = $derived(
        cn(
            className,
            toast.className,
            classNames?.toast,
            toast.classNames?.toast,
            classNames?.[toastTypeKey as keyof ToastClassnames],
            toast.classNames?.[toastTypeKey as keyof ToastClassnames],
        ),
    );

    /**
     * define effect
     *
     * sonner's own effects: the duration resets the remaining time, the close timer runs unless the stack
     * is expanded, touched or the page is hidden, a `delete` from toast.dismiss() starts the exit, and
     * the measured height follows content updates.
     */
    $effect(() => {
        remainingTime = duration;
    });

    $effect(() => {
        if ((toast.promise && toastType === 'loading') || toast.duration === Infinity || toast.type === 'loading') {
            return;
        }
        const paused = expanded || interacting || documentHidden;
        let timeoutId: ReturnType<typeof setTimeout> | undefined;
        const current = toast;
        untrack(() => {
            if (paused) pauseTimer();
            else timeoutId = startTimer(current);
        });
        return () => clearTimeout(timeoutId);
    });

    $effect(() => {
        if (!toast.delete) return;
        const current = toast;
        untrack(() => {
            deleteToast();
            current.onDismiss?.call(current, current);
        });
    });

    $effect(() => {
        void [mounted, toast.title, toast.description, toast.id, toast.jsx, toast.action, toast.cancel];
        untrack(measureHeight);
    });

    onMount(() => {
        const node = toastRef;
        if (!node) return;
        const id = toast.id;
        const height = node.getBoundingClientRect().height;
        initialHeight = height;
        setHeights((h) => [{ toastId: id, height, position: toast.position }, ...h]);
        mounted = true;
        return () => setHeights((h) => h.filter((height) => height.toastId !== id));
    });

    /**
     * join class names, skipping empty ones
     */
    function cn(...classes: Array<string | undefined>) {
        return classes.filter(Boolean).join(' ');
    }

    /**
     * a toast can be swiped towards the edges it sits at
     */
    function getDefaultSwipeDirections(position: string): SwipeDirection[] {
        const [y, x] = position.split('-');
        const directions: SwipeDirection[] = [];
        if (y) directions.push(y as SwipeDirection);
        if (x) directions.push(x as SwipeDirection);
        return directions;
    }

    /**
     * sonner's default icon for a toast type
     */
    function getAsset(type: ToastT['type']): Snippet | null {
        switch (type) {
            case 'success':
                return successIcon;
            case 'info':
                return infoIcon;
            case 'warning':
                return warningIcon;
            case 'error':
                return errorIcon;
            default:
                return null;
        }
    }

    /**
     * an action or cancel object, as opposed to a snippet rendered in its place
     */
    function isAction(action: Action | Snippet | undefined): action is Action {
        return typeof action === 'object' && action.label !== undefined;
    }

    /**
     * re-measure the natural height after content updates (sonner's layout effect)
     */
    function measureHeight() {
        if (!mounted || !toastRef) return;
        const id = toast.id;
        const originalHeight = toastRef.style.height;
        toastRef.style.height = 'auto';
        const newHeight = toastRef.getBoundingClientRect().height;
        toastRef.style.height = originalHeight;
        initialHeight = newHeight;
        setHeights((heights) =>
            heights.some((height) => height.toastId === id)
                ? heights.map((height) => (height.toastId === id ? { ...height, height: newHeight } : height))
                : [{ toastId: id, height: newHeight, position: toast.position }, ...heights],
        );
    }

    /**
     * start the exit: keep the current offset for the animation, then unmount
     */
    function deleteToast() {
        const current = toast;
        removed = true;
        offsetBeforeRemove = offset;
        setHeights((h) => h.filter((height) => height.toastId !== current.id));
        setTimeout(() => removeToast(current), TIME_BEFORE_UNMOUNT);
    }

    /**
     * pause the close timer and keep the time that is left
     */
    function pauseTimer() {
        if (lastCloseTimerStartTime < closeTimerStartTime) {
            const elapsedTime = new Date().getTime() - closeTimerStartTime;
            remainingTime = remainingTime - elapsedTime;
        }
        lastCloseTimerStartTime = new Date().getTime();
    }

    /**
     * (re)start the close timer with the time that is left; an infinite duration never closes
     */
    function startTimer(current: ToastT) {
        if (remainingTime === Infinity) return undefined;
        closeTimerStartTime = new Date().getTime();
        return setTimeout(() => {
            current.onAutoClose?.call(current, current);
            deleteToast();
        }, remainingTime);
    }

    /**
     * close button: dismiss right away
     */
    function handleClose() {
        if (disabled || !dismissible) return;
        deleteToast();
        toast.onDismiss?.call(toast, toast);
    }

    /**
     * cancel button: run its handler and dismiss
     */
    function handleCancel(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        if (!isAction(toast.cancel)) return;
        if (!dismissible) return;
        toast.cancel.onClick?.call(toast.cancel, event);
        deleteToast();
    }

    /**
     * action button: run its handler and dismiss unless it called preventDefault()
     */
    function handleAction(event: MouseEvent & { currentTarget: EventTarget & HTMLButtonElement }) {
        if (!isAction(toast.action)) return;
        toast.action.onClick?.call(toast.action, event);
        if (event.defaultPrevented) return;
        deleteToast();
    }

    /**
     * end of a native drag: drop the swipe state
     */
    function handleDragEnd() {
        swiping = false;
        swipeDirection = null;
        pointerStart = null;
    }

    /**
     * start a swipe (buttons keep their click, they only capture the pointer)
     */
    function handlePointerDown(event: PointerEvent) {
        if (event.button === 2) return;
        if (disabled || !dismissible) return;
        dragStartTime = new Date();
        offsetBeforeRemove = offset;
        const target = event.target as HTMLElement;
        target.setPointerCapture(event.pointerId);
        if (target.tagName === 'BUTTON') return;
        swiping = true;
        pointerStart = { x: event.clientX, y: event.clientY };
    }

    /**
     * end a swipe: dismiss when it went far or fast enough in an allowed direction, else snap back
     */
    function handlePointerUp() {
        if (swipeOut || !dismissible) return;
        pointerStart = null;
        const swipeAmountX = Number(toastRef?.style.getPropertyValue('--swipe-amount-x').replace('px', '') || 0);
        const swipeAmountY = Number(toastRef?.style.getPropertyValue('--swipe-amount-y').replace('px', '') || 0);
        const timeTaken = new Date().getTime() - (dragStartTime?.getTime() ?? 0);
        const swipeAmount = swipeDirection === 'x' ? swipeAmountX : swipeAmountY;
        const velocity = Math.abs(swipeAmount) / timeTaken;
        const isAllowedDirection =
            swipeDirection === 'x'
                ? swipeDirections.includes(swipeAmountX > 0 ? 'right' : 'left')
                : swipeDirections.includes(swipeAmountY > 0 ? 'bottom' : 'top');
        if (isAllowedDirection && (Math.abs(swipeAmount) >= SWIPE_THRESHOLD || velocity > 0.11)) {
            offsetBeforeRemove = offset;
            toast.onDismiss?.call(toast, toast);
            if (swipeDirection === 'x') swipeOutDirection = swipeAmountX > 0 ? 'right' : 'left';
            else swipeOutDirection = swipeAmountY > 0 ? 'down' : 'up';
            deleteToast();
            swipeOut = true;
            return;
        }
        toastRef?.style.setProperty('--swipe-amount-x', '0px');
        toastRef?.style.setProperty('--swipe-amount-y', '0px');
        isSwiped = false;
        swiping = false;
        swipeDirection = null;
    }

    /**
     * follow the pointer in the locked direction; movement the wrong way is dampened
     */
    function handlePointerMove(event: PointerEvent) {
        if (!pointerStart || !dismissible) return;
        const isHighlighted = (window.getSelection()?.toString().length ?? 0) > 0;
        if (isHighlighted) return;
        const yDelta = event.clientY - pointerStart.y;
        const xDelta = event.clientX - pointerStart.x;
        if (!swipeDirection && (Math.abs(xDelta) > 1 || Math.abs(yDelta) > 1)) {
            swipeDirection = Math.abs(xDelta) > Math.abs(yDelta) ? 'x' : 'y';
        }
        const swipeAmount = { x: 0, y: 0 };
        const getDampening = (delta: number) => 1 / (1.5 + Math.abs(delta) / 20);
        if (swipeDirection === 'y') {
            if (swipeDirections.includes('top') || swipeDirections.includes('bottom')) {
                if (
                    (swipeDirections.includes('top') && yDelta < 0) ||
                    (swipeDirections.includes('bottom') && yDelta > 0)
                ) {
                    swipeAmount.y = yDelta;
                } else {
                    const dampenedDelta = yDelta * getDampening(yDelta);
                    swipeAmount.y = Math.abs(dampenedDelta) < Math.abs(yDelta) ? dampenedDelta : yDelta;
                }
            }
        } else if (swipeDirection === 'x') {
            if (swipeDirections.includes('left') || swipeDirections.includes('right')) {
                if (
                    (swipeDirections.includes('left') && xDelta < 0) ||
                    (swipeDirections.includes('right') && xDelta > 0)
                ) {
                    swipeAmount.x = xDelta;
                } else {
                    const dampenedDelta = xDelta * getDampening(xDelta);
                    swipeAmount.x = Math.abs(dampenedDelta) < Math.abs(xDelta) ? dampenedDelta : xDelta;
                }
            }
        }
        if (Math.abs(swipeAmount.x) > 0 || Math.abs(swipeAmount.y) > 0) isSwiped = true;
        toastRef?.style.setProperty('--swipe-amount-x', `${swipeAmount.x}px`);
        toastRef?.style.setProperty('--swipe-amount-y', `${swipeAmount.y}px`);
    }
</script>

{#snippet content(value: ToastContent | undefined)}
    {#if typeof value === 'function'}
        {@render value()}
    {:else}
        {value}
    {/if}
{/snippet}

{#snippet successIcon()}
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 20 20"
        fill="currentColor"
        height="20"
        width="20"
        aria-hidden="true"
    >
        <path
            fill-rule="evenodd"
            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"
            clip-rule="evenodd"
        />
    </svg>
{/snippet}

{#snippet warningIcon()}
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        fill="currentColor"
        height="20"
        width="20"
        aria-hidden="true"
    >
        <path
            fill-rule="evenodd"
            d="M9.401 3.003c1.155-2 4.043-2 5.197 0l7.355 12.748c1.154 2-.29 4.5-2.599 4.5H4.645c-2.309 0-3.752-2.5-2.598-4.5L9.4 3.003zM12 8.25a.75.75 0 01.75.75v3.75a.75.75 0 01-1.5 0V9a.75.75 0 01.75-.75zm0 8.25a.75.75 0 100-1.5.75.75 0 000 1.5z"
            clip-rule="evenodd"
        />
    </svg>
{/snippet}

{#snippet infoIcon()}
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 20 20"
        fill="currentColor"
        height="20"
        width="20"
        aria-hidden="true"
    >
        <path
            fill-rule="evenodd"
            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z"
            clip-rule="evenodd"
        />
    </svg>
{/snippet}

{#snippet errorIcon()}
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 20 20"
        fill="currentColor"
        height="20"
        width="20"
        aria-hidden="true"
    >
        <path
            fill-rule="evenodd"
            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z"
            clip-rule="evenodd"
        />
    </svg>
{/snippet}

{#snippet closeIcon()}
    <svg
        xmlns="http://www.w3.org/2000/svg"
        width="12"
        height="12"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.5"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        <line x1="18" y1="6" x2="6" y2="18" />
        <line x1="6" y1="6" x2="18" y2="18" />
    </svg>
{/snippet}

{#snippet loadingIcon()}
    {#if icons?.loading}
        <div
            class={cn(classNames?.loader, toast.classNames?.loader, 'sonner-loader')}
            data-visible={toastType === 'loading'}
        >
            {@render icons.loading()}
        </div>
    {:else}
        <div
            class={cn('sonner-loading-wrapper', cn(classNames?.loader, toast.classNames?.loader))}
            data-visible={toastType === 'loading'}
        >
            <div class="sonner-spinner">
                {#each bars as bar (bar)}
                    <div class="sonner-loading-bar"></div>
                {/each}
            </div>
        </div>
    {/if}
{/snippet}

{#snippet button(action: Action | Snippet | undefined, kind: 'cancel' | 'action')}
    {#if typeof action === 'function'}
        {@render action()}
    {:else if action && isAction(action)}
        {#if kind === 'cancel'}
            <button
                data-button="true"
                data-cancel="true"
                style={toast.cancelButtonStyle || cancelButtonStyle}
                class={cn(classNames?.cancelButton, toast.classNames?.cancelButton)}
                onclick={handleCancel}
            >
                {@render content(action.label)}
            </button>
        {:else}
            <button
                data-button="true"
                data-action="true"
                style={toast.actionButtonStyle || actionButtonStyle}
                class={cn(classNames?.actionButton, toast.classNames?.actionButton)}
                onclick={handleAction}
            >
                {@render content(action.label)}
            </button>
        {/if}
    {/if}
{/snippet}

<!-- svelte-ignore a11y_no_noninteractive_tabindex, a11y_no_noninteractive_element_interactions -->
<li
    bind:this={toastRef}
    tabindex="0"
    class={toastClass}
    data-sonner-toast=""
    data-rich-colors={toast.richColors ?? defaultRichColors}
    data-styled={!(toast.jsx || toast.unstyled || unstyled)}
    data-mounted={mounted}
    data-promise={!!toast.promise}
    data-swiped={isSwiped}
    data-removed={removed}
    data-visible={isVisible}
    data-y-position={yPosition}
    data-x-position={xPosition}
    data-index={index}
    data-front={isFront}
    data-swiping={swiping}
    data-dismissible={dismissible}
    data-type={toastType}
    data-invert={invert}
    data-swipe-out={swipeOut}
    data-swipe-direction={swipeOutDirection}
    data-expanded={!!(expanded || (expandByDefault && mounted))}
    data-testid={toast.testId}
    style:--index={index}
    style:--toasts-before={index}
    style:--z-index={toasts.length - index}
    style:--offset="{removed ? offsetBeforeRemove : offset}px"
    style:--initial-height={expandByDefault ? 'auto' : `${initialHeight}px`}
    style={cn(style, toast.style) || undefined}
    ondragend={handleDragEnd}
    onpointerdown={handlePointerDown}
    onpointerup={handlePointerUp}
    onpointermove={handlePointerMove}
>
    {#if closeButton && !toast.jsx && toastType !== 'loading'}
        <button
            aria-label={closeButtonAriaLabel}
            data-disabled={disabled}
            data-close-button="true"
            class={cn(classNames?.closeButton, toast.classNames?.closeButton)}
            onclick={handleClose}
        >
            {@render (icons?.close ?? closeIcon)()}
        </button>
    {/if}
    {#if showIcon}
        <div data-icon="" class={cn(classNames?.icon, toast.classNames?.icon)}>
            {#if toastType === 'loading' && toast.icon}
                {@render toast.icon()}
            {:else if toastType === 'loading' || toast.promise}
                {@render loadingIcon()}
            {/if}
            {#if toastType !== 'loading' && icon}
                {@render icon()}
            {/if}
        </div>
    {/if}
    <div data-content="" class={cn(classNames?.content, toast.classNames?.content)}>
        <div data-title="" class={cn(classNames?.title, toast.classNames?.title)}>
            {#if toast.jsx}
                <toast.jsx id={toast.id} />
            {:else}
                {@render content(toast.title)}
            {/if}
        </div>
        {#if toast.description}
            <div
                data-description=""
                class={cn(
                    descriptionClassName,
                    toast.descriptionClassName,
                    classNames?.description,
                    toast.classNames?.description,
                )}
            >
                {@render content(toast.description)}
            </div>
        {/if}
    </div>
    {@render button(toast.cancel, 'cancel')}
    {@render button(toast.action, 'action')}
</li>
