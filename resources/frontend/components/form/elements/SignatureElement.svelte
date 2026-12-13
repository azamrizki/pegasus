<!--
@component
SignatureElement — a signature pad (Vueform's Signature element): draw with a mouse, finger or pen on a canvas that
follows its container's width and the screen's pixel ratio. The value is the drawing as a PNG data URL, `null` when
empty; a field that mounts with a value shows it, and new strokes are drawn over it. Undo takes back the last stroke,
Clear empties the pad. `height` is the pad height in px, `penColor` any CSS colour (the text colour by default);
read-only while disabled.

```svelte
<SignatureElement name="signature" label={t('contract.fields.signature')} height={200} required />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import FormField from '../FormField.svelte';

    /**
     * define types
     *
     * Points are in CSS pixels of the pad; `width` is the line width up to that point (pen pressure).
     */
    interface Point {
        x: number;
        y: number;
        width: number;
    }

    interface Props extends Omit<ElementProps, 'horizontal'> {
        /** pad height in px */
        height?: number;
        /** stroke colour, any CSS colour; the text colour by default */
        penColor?: string;
        /** shown on the empty pad; defaults to `form.signature.placeholder` */
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, required, disabled = false, showIf, class: className, height = 180, penColor, placeholder }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * `strokes`, `drawing` and `base` (the image of a value the pad did not draw itself) live outside the reactive
     * graph: the canvas is redrawn from them by hand. `exported` is the last value the pad wrote, so a value written
     * from outside (a form reset) is told apart and replaces the drawing.
     */
    const LINE_WIDTH = 2.5;
    let strokes: Point[][] = [];
    let drawing: Point[] | null = null;
    let base: HTMLImageElement | null = null;
    let exported = $state<string | null>(null);
    let strokeCount = $state(0);
    const empty = $derived(typeof field.value !== 'string' || field.value === '');
    const canUndo = $derived(!field.disabled && strokeCount > 0 && field.value === exported);
    /** take back the last stroke / empty the pad: set by the pad once its canvas is mounted */
    let undoStroke = () => {};
    let clearPad = () => {};

    /**
     * The pad's canvas: keeps its backing store at the container width × the pixel ratio (ResizeObserver), draws
     * pointer strokes, and redraws when the value changes from outside. Browser-only: runs as an attachment.
     */
    function pad(canvas: HTMLCanvasElement) {
        const context = canvas.getContext('2d');
        if (!context) return;
        let size = { width: 0, height: 0 };

        /** the line colour: the canvas' resolved text colour, which `--signature-pen` sets */
        const color = () => getComputedStyle(canvas).color;

        /** draw one stroke as round segments, each with the width of its end point */
        const drawStroke = (points: Point[], from = 1) => {
            context.strokeStyle = color();
            context.fillStyle = context.strokeStyle;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            if (points.length === 1 && from <= 1) {
                context.beginPath();
                context.arc(points[0].x, points[0].y, points[0].width / 2, 0, Math.PI * 2);
                context.fill();
                return;
            }
            for (let index = Math.max(from, 1); index < points.length; index++) {
                context.beginPath();
                context.lineWidth = points[index].width;
                context.moveTo(points[index - 1].x, points[index - 1].y);
                context.lineTo(points[index].x, points[index].y);
                context.stroke();
            }
        };

        /** repaint the base image and every stroke */
        const redraw = () => {
            context.clearRect(0, 0, size.width, size.height);
            if (base && base.naturalWidth) {
                const scale = Math.min(size.width / base.naturalWidth, size.height / base.naturalHeight);
                context.drawImage(base, 0, 0, base.naturalWidth * scale, base.naturalHeight * scale);
            }
            for (const stroke of strokes) drawStroke(stroke);
        };

        /** match the backing store to the displayed size and the pixel ratio */
        const resize = () => {
            const rect = canvas.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            const ratio = window.devicePixelRatio || 1;
            size = { width: rect.width, height: rect.height };
            canvas.width = Math.round(rect.width * ratio);
            canvas.height = Math.round(rect.height * ratio);
            context.setTransform(ratio, 0, 0, ratio, 0, 0);
            redraw();
        };

        /** a pointer position as a point of the pad */
        const pointOf = (event: PointerEvent): Point => {
            const rect = canvas.getBoundingClientRect();
            const pressure = event.pointerType === 'pen' && event.pressure > 0 ? event.pressure : 0.5;
            return { x: event.clientX - rect.left, y: event.clientY - rect.top, width: LINE_WIDTH * (0.5 + pressure) };
        };

        /** start a stroke with the primary button, finger or pen */
        const down = (event: PointerEvent) => {
            if (field.disabled || !event.isPrimary || event.button !== 0) return;
            event.preventDefault();
            canvas.setPointerCapture(event.pointerId);
            drawing = [pointOf(event)];
            drawStroke(drawing);
        };

        /** extend the stroke with every coalesced position */
        const move = (event: PointerEvent) => {
            if (!drawing) return;
            const from = drawing.length;
            const events = typeof event.getCoalescedEvents === 'function' ? event.getCoalescedEvents() : [];
            for (const item of events.length ? events : [event]) drawing.push(pointOf(item));
            drawStroke(drawing, from);
        };

        /** finish the stroke and store the drawing */
        const up = () => {
            if (!drawing) return;
            strokes.push(drawing);
            drawing = null;
            strokeCount = strokes.length;
            commit(canvas.toDataURL('image/png'));
        };

        /** a value written from outside replaces the drawing */
        const sync = (value: string | null) => {
            if (value === exported) return;
            strokes = [];
            drawing = null;
            base = null;
            redraw();
            if (typeof value !== 'string' || !value.startsWith('data:image/')) return;
            const image = new Image();
            image.onload = () => {
                if (field.value !== value) return;
                base = image;
                redraw();
            };
            image.src = value;
        };

        undoStroke = () => {
            strokes.pop();
            strokeCount = strokes.length;
            redraw();
            commit(strokes.length || base ? canvas.toDataURL('image/png') : null);
        };

        clearPad = () => {
            strokes = [];
            base = null;
            strokeCount = 0;
            redraw();
            commit(null);
        };

        $effect(() => {
            const value = field.value;
            untrack(() => sync(value));
        });

        const observer = new ResizeObserver(resize);
        observer.observe(canvas);
        canvas.addEventListener('pointerdown', down);
        canvas.addEventListener('pointermove', move);
        canvas.addEventListener('pointerup', up);
        canvas.addEventListener('pointercancel', up);

        return () => {
            observer.disconnect();
            canvas.removeEventListener('pointerdown', down);
            canvas.removeEventListener('pointermove', move);
            canvas.removeEventListener('pointerup', up);
            canvas.removeEventListener('pointercancel', up);
        };
    }

    /**
     * store the drawing (or none) and validate it: a pad has no blur to wait for
     */
    function commit(value: string | null) {
        exported = value;
        field.value = value;
        field.blur();
    }
</script>

<FormField {label} {description} {info} error={field.error} {columns} {required} {showIf} class={className}>
    <div class="form-signature" data-disabled={field.disabled ? '' : undefined} data-invalid={field.error ? '' : undefined} style:--signature-height={`${height}px`}>
        <canvas
            {@attach pad}
            id={field.id}
            class="form-signature-canvas"
            aria-label={label ?? t('form.signature.pad')}
            style:--signature-pen={penColor}
        ></canvas>
        {#if empty}
            <span class="form-signature-placeholder" aria-hidden="true">{placeholder ?? t('form.signature.placeholder')}</span>
        {/if}
        <span class="form-signature-line" aria-hidden="true"></span>
        <div class="form-signature-actions">
            <Button type="button" size="icon-xs" variant="ghost" disabled={!canUndo} onclick={() => undoStroke()} aria-label={t('form.signature.undo')} title={t('form.signature.undo')}>
                <Icon name="tabler:arrow-back-up" />
            </Button>
            <Button type="button" size="icon-xs" variant="ghost" disabled={field.disabled || empty} onclick={() => clearPad()} aria-label={t('form.clear')} title={t('form.clear')}>
                <Icon name="x" />
            </Button>
        </div>
    </div>
</FormField>
