/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';

/**
 * define types
 */
export type PointerDownOutsideEvent = CustomEvent<{ originalEvent: PointerEvent }>;
export type FocusOutsideEvent = CustomEvent<{ originalEvent: FocusEvent }>;

export interface DismissableLayerOptions {
    /** while true, everything below this layer ignores the pointer (modal overlays) */
    disableOutsidePointerEvents?: boolean;
    onEscapeKeyDown?: (event: KeyboardEvent) => void;
    onPointerDownOutside?: (event: PointerDownOutsideEvent) => void;
    onFocusOutside?: (event: FocusOutsideEvent) => void;
    onInteractOutside?: (event: PointerDownOutsideEvent | FocusOutsideEvent) => void;
    /** called when the layer should close: Escape, or an outside interaction nobody prevented */
    onDismiss?: () => void;
    /** elements that count as inside the layer (Radix's DismissableLayerBranch), e.g. a trigger */
    branches?: () => (Element | null | undefined)[];
}

interface Layer {
    node: HTMLElement;
    options: () => DismissableLayerOptions;
}

/**
 * define variable
 *
 * The layer stack is browser-only global state by nature (one document, one stack), like Radix's context.
 * Layers are pushed in mount order: the last one is the top-most.
 */
const layers: Layer[] = [];
let bodyPointerEvents = '';

/**
 * index of the highest layer that blocks pointer events below it (-1 when none)
 */
function highestBlockingIndex(): number {
    for (let i = layers.length - 1; i >= 0; i--) if (layers[i].options().disableOutsidePointerEvents) return i;
    return -1;
}

/**
 * apply Radix's pointer-events rules: body off while a blocking layer exists, layers at or above it back on
 */
function syncPointerEvents() {
    const blocking = highestBlockingIndex();
    if (blocking >= 0 && document.body.style.pointerEvents !== 'none') {
        bodyPointerEvents = document.body.style.pointerEvents;
        document.body.style.pointerEvents = 'none';
    } else if (blocking < 0 && document.body.style.pointerEvents === 'none') {
        document.body.style.pointerEvents = bodyPointerEvents;
    }
    layers.forEach((layer, index) => {
        layer.node.style.pointerEvents = blocking < 0 ? '' : index >= blocking ? 'auto' : 'none';
    });
}

/**
 * true when the target sits in this layer, one of its branches, or a layer opened above it (nested layers,
 * which Radix finds through the React tree and the DOM cannot)
 */
function isInside(layer: Layer, target: Node | null): boolean {
    if (!target) return false;
    if (layer.node.contains(target)) return true;
    if ((layer.options().branches?.() ?? []).some((branch) => branch?.contains(target))) return true;
    return layers.slice(layers.indexOf(layer) + 1).some((above) => above.node.contains(target));
}

/**
 * DismissableLayer — Radix's outside-interaction and Escape handling for overlays.
 *
 * Attach it to the overlay content: `{@attach dismissableLayer(() => ({ onDismiss: close, ... }))}`.
 * Options are read on every event, so they can be reactive. Escape only reaches the top-most layer;
 * a pointer-down or focus outside reaches each layer whose pointer events are not blocked by a modal above.
 */
export function dismissableLayer(options: () => DismissableLayerOptions): Attachment<HTMLElement> {
    return (node) => {
        const layer: Layer = { node, options };
        layers.push(layer);
        syncPointerEvents();

        const handleKeydown = (event: KeyboardEvent) => {
            if (event.key !== 'Escape' || layers[layers.length - 1] !== layer) return;
            const current = options();
            current.onEscapeKeyDown?.(event);
            if (!event.defaultPrevented && current.onDismiss) {
                event.preventDefault();
                current.onDismiss();
            }
        };

        const handlePointerDown = (event: PointerEvent) => {
            if (isInside(layer, event.target as Node) || layers.indexOf(layer) < highestBlockingIndex()) return;
            const current = options();
            const outside: PointerDownOutsideEvent = new CustomEvent('dismissableLayer.pointerDownOutside', {
                cancelable: true,
                detail: { originalEvent: event },
            });
            Object.defineProperty(outside, 'target', { value: event.target });
            current.onPointerDownOutside?.(outside);
            current.onInteractOutside?.(outside);
            if (!outside.defaultPrevented) current.onDismiss?.();
        };

        const handleFocusIn = (event: FocusEvent) => {
            if (isInside(layer, event.target as Node)) return;
            const current = options();
            const outside: FocusOutsideEvent = new CustomEvent('dismissableLayer.focusOutside', {
                cancelable: true,
                detail: { originalEvent: event },
            });
            Object.defineProperty(outside, 'target', { value: event.target });
            current.onFocusOutside?.(outside);
            current.onInteractOutside?.(outside);
            if (!outside.defaultPrevented) current.onDismiss?.();
        };

        /** like Radix, start listening on the next tick so the event that opened the layer doesn't close it */
        const timer = setTimeout(() => {
            document.addEventListener('pointerdown', handlePointerDown, true);
            document.addEventListener('focusin', handleFocusIn);
        });
        document.addEventListener('keydown', handleKeydown);

        return () => {
            clearTimeout(timer);
            document.removeEventListener('keydown', handleKeydown);
            document.removeEventListener('pointerdown', handlePointerDown, true);
            document.removeEventListener('focusin', handleFocusIn);
            layers.splice(layers.indexOf(layer), 1);
            node.style.pointerEvents = '';
            syncPointerEvents();
        };
    };
}
