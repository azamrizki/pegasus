<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { Direction } from '@/frontend/components/ui/direction';

    import { untrack } from 'svelte';
    import { useDirection } from '@/frontend/components/ui/direction';

    /**
     * define types
     */
    interface Props extends Omit<HTMLAttributes<HTMLSpanElement>, 'dir' | 'children'> {
        value?: number[];
        defaultValue?: number[];
        onValueChange?: (value: number[]) => void;
        onValueCommit?: (value: number[]) => void;
        min?: number;
        max?: number;
        step?: number;
        minStepsBetweenThumbs?: number;
        preserveThumbOrder?: boolean;
        orientation?: 'horizontal' | 'vertical';
        inverted?: boolean;
        dir?: Direction;
        disabled?: boolean;
        name?: string;
        form?: string;
        ref?: HTMLSpanElement | null;
    }

    /**
     * define props
     */
    let {
        min = 0,
        max = 100,
        step = 1,
        defaultValue,
        value = $bindable(defaultValue ?? [min]),
        onValueChange,
        onValueCommit,
        minStepsBetweenThumbs = 0,
        preserveThumbOrder = false,
        orientation = 'horizontal',
        inverted = false,
        dir,
        disabled = false,
        name,
        form,
        ref = $bindable(null),
        class: className,
        onpointerdown,
        onpointermove,
        onpointerup,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define injection
     */
    const directionContext = useDirection();

    /**
     * define variable
     *
     * `edge` mirrors Radix's orientation context: which side value 0 starts from, which size to measure,
     * and the sign used by the keyboard and the in-bounds thumb offset.
     */
    const PAGE_KEYS = ['PageUp', 'PageDown'];
    const ARROW_KEYS = ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'];
    const BACK_KEYS: Record<string, string[]> = {
        'from-left': ['Home', 'PageDown', 'ArrowDown', 'ArrowLeft'],
        'from-right': ['Home', 'PageDown', 'ArrowDown', 'ArrowRight'],
        'from-bottom': ['Home', 'PageDown', 'ArrowDown', 'ArrowLeft'],
        'from-top': ['Home', 'PageDown', 'ArrowUp', 'ArrowLeft'],
    };

    const direction = $derived(dir ?? directionContext.current);
    const isHorizontal = $derived(orientation === 'horizontal');
    const edge = $derived.by(() => {
        if (isHorizontal) {
            const fromLeft = (direction === 'ltr' && !inverted) || (direction === 'rtl' && inverted);
            return { start: fromLeft ? 'left' : 'right', end: fromLeft ? 'right' : 'left', sign: fromLeft ? 1 : -1, slide: fromLeft ? 'from-left' : 'from-right' };
        }
        return { start: inverted ? 'top' : 'bottom', end: inverted ? 'bottom' : 'top', sign: inverted ? -1 : 1, slide: inverted ? 'from-top' : 'from-bottom' };
    });
    const percentages = $derived(value.map((current) => toPercentage(current)));
    const rangeStart = $derived(value.length > 1 ? Math.min(...percentages) : 0);
    const rangeEnd = $derived(100 - Math.max(...percentages));
    const thumbIndexes = $derived(value.map((_, index) => index));
    const isFormControl = $derived(ref ? !!form || !!ref.closest('form') : true);
    const thumbWidths = $state<number[]>([]);
    const thumbHeights = $state<number[]>([]);
    /** `bind:this` into an array slot needs a reactive array; the elements themselves are not proxied */
    const thumbs = $state<HTMLSpanElement[]>([]);
    const bubbleInputs = $state<HTMLInputElement[]>([]);
    const initialValues = untrack(() => [...value]);
    let valueIndexToChange = 0;
    let valuesBeforeSlideStart: number[] = [];
    let isKeyboardInteraction = false;
    let isUserChange = false;
    let prevValues = initialValues;
    let rect: DOMRect | undefined;

    /**
     * define effect
     *
     * Lets forms hear user changes: each changed bubble input fires a bubbling `input` event, like Radix.
     */
    $effect(() => {
        const current = [...value];
        const previous = prevValues;
        const notify = isUserChange;
        prevValues = current;
        isUserChange = false;
        if (!notify) return;
        current.forEach((next, index) => {
            if (next !== previous[index]) bubbleInputs[index]?.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });

    /**
     * clamp a number into [lower, upper]
     */
    function clamp(input: number, lower: number, upper: number) {
        return Math.min(upper, Math.max(lower, input));
    }

    /**
     * position of a value along the track, 0–100
     */
    function toPercentage(input: number) {
        return clamp((100 / (max - min)) * (input - min), 0, 100);
    }

    /**
     * number of decimals of the step, so snapped values don't drift (0.1 + 0.2)
     */
    function getDecimalCount(input: number) {
        if (!Number.isFinite(input)) return 0;
        const text = input.toString();
        if (text.includes('e')) {
            const [coefficient, exponent] = text.split('e');
            return Math.max(0, (coefficient.split('.')[1] || '').length - Number(exponent));
        }
        return (text.split('.')[1] || '').length;
    }

    /**
     * round to a number of decimals
     */
    function roundValue(input: number, decimalCount: number) {
        const rounder = Math.pow(10, decimalCount);
        return Math.round(input * rounder) / rounder;
    }

    /**
     * map a value from one range onto another
     */
    function linearScale(input: [number, number], output: [number, number]) {
        return (current: number) => {
            if (input[0] === input[1] || output[0] === output[1]) return output[0];
            const ratio = (output[1] - output[0]) / (input[1] - input[0]);
            return output[0] + ratio * (current - input[0]);
        };
    }

    /**
     * pixels that keep a thumb inside the track at both ends (Radix getThumbInBoundsOffset)
     */
    function getThumbInBoundsOffset(size: number, percent: number, sign: number) {
        const halfSize = size / 2;
        const offset = linearScale([0, 50], [0, halfSize]);
        return (halfSize - offset(percent) * sign) * sign;
    }

    /**
     * Radix's accessible name for a thumb when there are several
     */
    function getLabel(index: number, total: number) {
        if (total > 2) return `Value ${index + 1} of ${total}`;
        if (total === 2) return ['Minimum', 'Maximum'][index];
        return undefined;
    }

    /**
     * index of the value nearest to a pointer value, the thumb a track click moves
     */
    function getClosestValueIndex(values: number[], next: number) {
        if (values.length === 1) return 0;
        const distances = values.map((current) => Math.abs(current - next));
        return distances.indexOf(Math.min(...distances));
    }

    /**
     * true when every pair of neighbouring values is at least `distance` apart
     */
    function hasMinStepsBetweenValues(values: number[], distance: number) {
        if (distance <= 0) return true;
        const gaps = values.slice(0, -1).map((current, index) => values[index + 1] - current);
        return Math.min(...gaps) >= distance;
    }

    /**
     * next keyboard value: snaps an off-step value to the step first, otherwise moves by step × multiplier
     */
    function getNextStepValue(current: number, sign: number, multiplier: number) {
        const decimalCount = getDecimalCount(step);
        const stepsFromMin = (current - min) / step;
        const nearestSteps = Math.round(stepsFromMin);
        const isAligned = roundValue(nearestSteps * step + min, decimalCount) === roundValue(current, decimalCount);
        const nextSteps = isAligned ? nearestSteps + multiplier * sign : sign > 0 ? Math.ceil(stepsFromMin) : Math.floor(stepsFromMin);
        return roundValue(nextSteps * step + min, decimalCount);
    }

    /**
     * snap, clamp and store the value of one thumb, then focus that thumb (Radix updateValues)
     */
    function updateValues(input: number, atIndex: number, commit = false) {
        const decimalCount = getDecimalCount(step);
        const snapped = roundValue(Math.round((input - min) / step) * step + min, decimalCount);
        const next = clamp(snapped, min, max);
        const distance = minStepsBetweenThumbs * step;
        const previous = [...value];
        const constrained = preserveThumbOrder
            ? clamp(next, previous[atIndex - 1] === undefined ? min : previous[atIndex - 1] + distance, previous[atIndex + 1] === undefined ? max : previous[atIndex + 1] - distance)
            : next;
        const nextValues = [...previous];
        nextValues[atIndex] = constrained;
        nextValues.sort((a, b) => a - b);
        if (!hasMinStepsBetweenValues(nextValues, distance)) return;
        valueIndexToChange = preserveThumbOrder ? atIndex : nextValues.indexOf(constrained);
        if (String(nextValues) === String(previous)) return;
        isUserChange = true;
        value = nextValues;
        if (commit) onValueCommit?.(nextValues);
        thumbs[valueIndexToChange]?.focus({ preventScroll: true, focusVisible: isKeyboardInteraction } as FocusOptions);
        isKeyboardInteraction = false;
        onValueChange?.(nextValues);
    }

    /**
     * value under the pointer, measured against the root rect cached for the whole drag
     */
    function getValueFromPointer(event: PointerEvent) {
        if (!ref) return min;
        rect ??= ref.getBoundingClientRect();
        if (isHorizontal) {
            const scale = linearScale([0, rect.width], edge.sign > 0 ? [min, max] : [max, min]);
            return scale(event.clientX - rect.left);
        }
        const scale = linearScale([0, rect.height], edge.sign > 0 ? [max, min] : [min, max]);
        return scale(event.clientY - rect.top);
    }

    /**
     * capture the pointer; a press on a thumb focuses it, a press on the track moves the closest thumb there
     */
    function handlePointerDown(event: PointerEvent & { currentTarget: EventTarget & HTMLSpanElement }) {
        onpointerdown?.(event);
        if (event.defaultPrevented) return;
        if (!disabled) {
            valuesBeforeSlideStart = [...value];
            isKeyboardInteraction = false;
        }
        const target = event.target as HTMLElement;
        target.setPointerCapture(event.pointerId);
        event.preventDefault();
        if (thumbs.includes(target as HTMLSpanElement)) {
            target.focus({ preventScroll: true, focusVisible: false } as FocusOptions);
        } else if (!disabled) {
            const next = getValueFromPointer(event);
            updateValues(next, getClosestValueIndex(value, next));
        }
    }

    /**
     * drag the active thumb while the pointer is captured
     */
    function handlePointerMove(event: PointerEvent & { currentTarget: EventTarget & HTMLSpanElement }) {
        onpointermove?.(event);
        if (event.defaultPrevented) return;
        const target = event.target as HTMLElement;
        if (!disabled && target.hasPointerCapture(event.pointerId)) updateValues(getValueFromPointer(event), valueIndexToChange);
    }

    /**
     * end the drag and commit when the values changed
     */
    function handlePointerUp(event: PointerEvent & { currentTarget: EventTarget & HTMLSpanElement }) {
        onpointerup?.(event);
        if (event.defaultPrevented) return;
        const target = event.target as HTMLElement;
        if (!target.hasPointerCapture(event.pointerId)) return;
        target.releasePointerCapture(event.pointerId);
        rect = undefined;
        if (!disabled && String(value) !== String(valuesBeforeSlideStart)) onValueCommit?.([...value]);
    }

    /**
     * Home/End jump to min/max, arrows move one step, PageUp/PageDown and Shift+arrows ten steps
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLSpanElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented) return;
        if (event.key === 'Home') {
            if (!disabled) {
                isKeyboardInteraction = true;
                updateValues(min, 0, true);
            }
            event.preventDefault();
        } else if (event.key === 'End') {
            if (!disabled) {
                isKeyboardInteraction = true;
                updateValues(max, value.length - 1, true);
            }
            event.preventDefault();
        } else if (PAGE_KEYS.includes(event.key) || ARROW_KEYS.includes(event.key)) {
            if (!disabled) {
                isKeyboardInteraction = true;
                const isSkipKey = PAGE_KEYS.includes(event.key) || (event.shiftKey && ARROW_KEYS.includes(event.key));
                const sign = BACK_KEYS[edge.slide].includes(event.key) ? -1 : 1;
                const atIndex = valueIndexToChange;
                updateValues(getNextStepValue(value[atIndex], sign, isSkipKey ? 10 : 1), atIndex, true);
            }
            event.preventDefault();
        }
    }

    /**
     * restore the initial values when the owning form (or the one named by `form`) is reset
     */
    const resetWithForm: Attachment<HTMLSpanElement> = (node) => {
        const owner = form ? node.ownerDocument.getElementById(form) : node.closest('form');
        if (!(owner instanceof HTMLFormElement)) return;
        const reset = () => {
            value = [...initialValues];
            onValueChange?.([...initialValues]);
        };
        owner.addEventListener('reset', reset);
        return () => owner.removeEventListener('reset', reset);
    };
</script>

<span
    bind:this={ref}
    dir={isHorizontal ? direction : dir}
    data-orientation={orientation}
    data-disabled={disabled ? '' : undefined}
    aria-disabled={disabled}
    data-slot="slider"
    class={['ui-slider', className]}
    {...rest}
    style:--radix-slider-thumb-transform={isHorizontal ? 'translateX(-50%)' : 'translateY(50%)'}
    onpointerdown={handlePointerDown}
    onpointermove={handlePointerMove}
    onpointerup={handlePointerUp}
    onkeydown={handleKeydown}
    {@attach resetWithForm}
>
    <span data-orientation={orientation} data-disabled={disabled ? '' : undefined} data-slot="slider-track" class="ui-slider-track">
        <span
            data-orientation={orientation}
            data-disabled={disabled ? '' : undefined}
            data-slot="slider-range"
            class="ui-slider-range"
            style="{edge.start}: {rangeStart}%; {edge.end}: {rangeEnd}%;"
        ></span>
    </span>
    {#each thumbIndexes as index (index)}
        {@const size = isHorizontal ? thumbWidths[index] : thumbHeights[index]}
        {@const offset = size ? getThumbInBoundsOffset(size, percentages[index], edge.sign) : 0}
        <span style="transform: var(--radix-slider-thumb-transform); position: absolute; {edge.start}: calc({percentages[index]}% + {offset}px);">
            <span
                bind:this={thumbs[index]}
                bind:offsetWidth={thumbWidths[index]}
                bind:offsetHeight={thumbHeights[index]}
                role="slider"
                aria-label={getLabel(index, value.length)}
                aria-valuemin={min}
                aria-valuenow={value[index]}
                aria-valuemax={max}
                aria-orientation={orientation}
                data-orientation={orientation}
                data-disabled={disabled ? '' : undefined}
                tabindex={disabled ? undefined : 0}
                data-slot="slider-thumb"
                class="ui-slider-thumb"
                onfocus={() => (valueIndexToChange = index)}
            ></span>
        </span>
        {#if isFormControl}
            <input bind:this={bubbleInputs[index]} style:display="none" name={name ? name + (value.length > 1 ? '[]' : '') : undefined} {form} value={value[index]} />
        {/if}
    {/each}
</span>
