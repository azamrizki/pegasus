<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { ClassValue, HTMLInputAttributes } from 'svelte/elements';
    import type { InputOTPSlotState } from '@/frontend/lib/form/controls/input-otp/context';

    import { untrack } from 'svelte';
    import { setInputOTPContext } from '@/frontend/lib/form/controls/input-otp/context';

    /**
     * define types
     *
     * Mirrors the input-otp library: one transparent <input> covers the slots and owns value, focus and selection;
     * the slots only render the mirrored state. `containerClass` is the library's `containerClassName`.
     */
    interface Props extends Omit<HTMLInputAttributes, 'value' | 'defaultValue' | 'maxlength' | 'pattern' | 'children'> {
        value?: string;
        defaultValue?: string;
        onChange?: (value: string) => void;
        onComplete?: (value: string) => void;
        maxLength: number;
        pattern?: string | RegExp;
        textAlign?: 'left' | 'center' | 'right';
        pasteTransformer?: (pasted: string) => string;
        containerClass?: ClassValue;
        ref?: HTMLInputElement | null;
        children?: Snippet;
    }

    type SelectionDirection = 'forward' | 'backward' | 'none' | null;

    /**
     * define props
     */
    let {
        defaultValue,
        value = $bindable(defaultValue ?? ''),
        onChange,
        onComplete,
        maxLength,
        pattern,
        textAlign = 'left',
        inputmode = 'numeric',
        autocomplete,
        placeholder,
        spellcheck = false,
        pasteTransformer,
        disabled,
        containerClass,
        ref = $bindable(null),
        class: className,
        children,
        onpaste,
        onfocus,
        onblur,
        onmouseover,
        onmouseleave,
        ...rest
    }: Props = $props();

    /**
     * define variable
     *
     * `prevSelection` is the library's inputMetadataRef: the selection after the last sync, used to tell
     * whether the caret moved backward.
     */
    const isIOS = typeof window !== 'undefined' && !!window.CSS?.supports?.('-webkit-touch-callout', 'none');
    let isFocused = $state(false);
    let isHoveringInput = $state(false);
    let mirrorSelectionStart = $state<number | null>(null);
    let mirrorSelectionEnd = $state<number | null>(null);
    let rootHeight = $state<number | null>(null);
    let prevSelection: [number | null, number | null, SelectionDirection] = [null, null, 'none'];
    let previousValue = untrack(() => value);

    const regexp = $derived(pattern ? (typeof pattern === 'string' ? new RegExp(pattern) : pattern) : null);
    const slots = $derived<InputOTPSlotState[]>(
        Array.from({ length: maxLength }, (_, slotIdx) => {
            const isActive =
                isFocused &&
                mirrorSelectionStart !== null &&
                mirrorSelectionEnd !== null &&
                ((mirrorSelectionStart === mirrorSelectionEnd && slotIdx === mirrorSelectionStart) ||
                    (slotIdx >= mirrorSelectionStart && slotIdx < mirrorSelectionEnd));
            const char = value[slotIdx] !== undefined ? value[slotIdx] : null;
            const placeholderChar = value[0] !== undefined ? null : (placeholder?.[slotIdx] ?? null);
            return { char, placeholderChar, isActive, hasFakeCaret: isActive && char === null };
        }),
    );

    /**
     * define injection
     */
    setInputOTPContext({
        get slots() {
            return slots;
        },
        get isFocused() {
            return isFocused;
        },
        get isHovering() {
            return !disabled && isHoveringInput;
        },
    });

    /**
     * define effect
     *
     * Fires `onComplete` when the value just became full, whether the user or the parent changed it.
     */
    $effect(() => {
        const current = value;
        const previous = previousValue;
        previousValue = current;
        if (current !== previous && previous.length < maxLength && current.length === maxLength) {
            untrack(() => onComplete?.(current));
        }
    });

    /**
     * store a new value and tell the parent
     */
    function setValue(next: string) {
        value = next;
        onChange?.(next);
    }

    /**
     * keep a one-slot selection on the slot next to the caret (the library's selectionchange algorithm)
     */
    function handleSelectionChange() {
        const input = ref;
        if (!input) return;
        if (document.activeElement !== input) {
            mirrorSelectionStart = null;
            mirrorSelectionEnd = null;
            return;
        }

        const selStart = input.selectionStart;
        const selEnd = input.selectionEnd;
        const selDir = input.selectionDirection as SelectionDirection;
        const max = input.maxLength;
        const current = input.value;
        const prev = prevSelection;

        let start = -1;
        let end = -1;
        let direction: SelectionDirection = null;
        if (current.length !== 0 && selStart !== null && selEnd !== null) {
            const isSingleCaret = selStart === selEnd;
            const isInsertMode = selStart === current.length && current.length < max;

            if (isSingleCaret && !isInsertMode) {
                const caret = selStart;
                if (caret === 0) {
                    start = 0;
                    end = 1;
                    direction = 'forward';
                } else if (caret === max) {
                    start = caret - 1;
                    end = caret;
                    direction = 'backward';
                } else if (max > 1 && current.length > 1) {
                    let offset = 0;
                    if (prev[0] !== null && prev[1] !== null) {
                        direction = caret < prev[1] ? 'backward' : 'forward';
                        const wasPreviouslyInserting = prev[0] === prev[1] && prev[0] < max;
                        if (direction === 'backward' && !wasPreviouslyInserting) offset = -1;
                    }
                    start = offset + caret;
                    end = offset + caret + 1;
                }
            }

            if (start !== -1 && end !== -1 && start !== end) input.setSelectionRange(start, end, direction ?? undefined);
        }

        const nextStart = start !== -1 ? start : selStart;
        const nextEnd = end !== -1 ? end : selEnd;
        mirrorSelectionStart = nextStart;
        mirrorSelectionEnd = nextEnd;
        prevSelection = [nextStart, nextEnd, direction ?? selDir];
    }

    /**
     * cut to maxLength, reject what the pattern refuses (restoring the old text like a controlled React input)
     */
    function handleInput(event: Event & { currentTarget: EventTarget & HTMLInputElement }) {
        const input = event.currentTarget;
        const next = input.value.slice(0, maxLength);
        if (next.length > 0 && regexp && !regexp.test(next)) {
            event.preventDefault();
            input.value = value;
            return;
        }
        if (input.value !== next) input.value = next;
        if (next === value) return;
        /** deleting or cutting text fires no selectionchange of its own */
        if (next.length < value.length) document.dispatchEvent(new Event('selectionchange'));
        setValue(next);
    }

    /**
     * select the slot to fill: the last character when full, else the empty slot after the text
     */
    function handleFocus(event: FocusEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        const input = event.currentTarget;
        const start = Math.min(input.value.length, maxLength - 1);
        const end = input.value.length;
        input.setSelectionRange(start, end);
        mirrorSelectionStart = start;
        mirrorSelectionEnd = end;
        isFocused = true;
        onfocus?.(event);
    }

    /**
     * paste by hand on iOS (or always with a pasteTransformer), replacing the selection
     */
    function handlePaste(event: ClipboardEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        const input = event.currentTarget;
        if (pasteTransformer || (isIOS && event.clipboardData)) {
            const pasted = event.clipboardData?.getData('text/plain') ?? '';
            const content = pasteTransformer ? pasteTransformer(pasted) : pasted;
            event.preventDefault();

            const start = input.selectionStart ?? 0;
            const end = input.selectionEnd ?? start;
            const next = (value.slice(0, start) + content + value.slice(start !== end ? end : start)).slice(0, maxLength);
            if (!(next.length > 0 && regexp && !regexp.test(next))) {
                input.value = next;
                setValue(next);
                const selStart = Math.min(next.length, maxLength - 1);
                const selEnd = next.length;
                input.setSelectionRange(selStart, selEnd);
                mirrorSelectionStart = selStart;
                mirrorSelectionEnd = selEnd;
            }
        }
        onpaste?.(event);
    }

    /**
     * mount: remember the selection, pick up an already focused input and track the input's height
     * (the library's --root-height, which sizes the invisible text)
     */
    const mount: Attachment<HTMLInputElement> = (input) => {
        untrack(() => {
            prevSelection = [input.selectionStart, input.selectionEnd, input.selectionDirection as SelectionDirection];
            if (document.activeElement === input) {
                handleSelectionChange();
                isFocused = true;
            }
        });
        const updateRootHeight = () => (rootHeight = input.clientHeight);
        updateRootHeight();
        const observer = new ResizeObserver(updateRootHeight);
        observer.observe(input);
        return () => observer.disconnect();
    };

    /**
     * after each value or focus change, re-read the real selection a few times (the library's syncTimeouts),
     * also clearing a browser autofill state with a synthetic input event
     */
    function syncSelection(_value: string, _focused: boolean): Attachment<HTMLInputElement> {
        return (input) => {
            const sync = () => {
                input.dispatchEvent(new Event('input'));
                const start = input.selectionStart;
                const end = input.selectionEnd;
                if (start !== null && end !== null) {
                    mirrorSelectionStart = start;
                    mirrorSelectionEnd = end;
                    prevSelection = [start, end, input.selectionDirection as SelectionDirection];
                }
            };
            const timeouts = [setTimeout(sync, 0), setTimeout(sync, 10), setTimeout(sync, 50)];
            return () => timeouts.forEach((timeout) => clearTimeout(timeout));
        };
    }
</script>

<svelte:document onselectionchange={handleSelectionChange} />

<div
    data-input-otp-container="true"
    style="position: relative; cursor: {disabled ? 'default' : 'text'}; user-select: none; -webkit-user-select: none; pointer-events: none;"
    style:--root-height={rootHeight === null ? undefined : `${rootHeight}px`}
    class={['ui-input-otp-container', containerClass]}
>
    {@render children?.()}

    <div style="position: absolute; inset: 0; pointer-events: none;">
        <input
            bind:this={ref}
            autocomplete={autocomplete || 'one-time-code'}
            data-slot="input-otp"
            class={['ui-input-otp', className]}
            {disabled}
            {...rest}
            data-input-otp="true"
            data-input-otp-placeholder-shown={value.length === 0 || undefined}
            data-input-otp-mss={mirrorSelectionStart}
            data-input-otp-mse={mirrorSelectionEnd}
            {inputmode}
            pattern={regexp?.source}
            aria-placeholder={placeholder}
            style="position: absolute; inset: 0; width: 100%; height: 100%; display: flex; text-align: {textAlign}; opacity: 1; color: transparent; pointer-events: all; background: transparent; caret-color: transparent; border: 0 solid transparent; outline: 0 solid transparent; box-shadow: none; line-height: 1; letter-spacing: -.5em; font-size: var(--root-height, 16px); font-family: monospace; font-variant-numeric: tabular-nums;"
            maxlength={maxLength}
            {value}
            {spellcheck}
            onpaste={handlePaste}
            oninput={handleInput}
            onmouseover={(event) => {
                isHoveringInput = true;
                onmouseover?.(event);
            }}
            onmouseleave={(event) => {
                isHoveringInput = false;
                onmouseleave?.(event);
            }}
            onfocus={handleFocus}
            onblur={(event) => {
                isFocused = false;
                onblur?.(event);
            }}
            {@attach mount}
            {@attach syncSelection(value, isFocused)}
        />
    </div>
</div>
