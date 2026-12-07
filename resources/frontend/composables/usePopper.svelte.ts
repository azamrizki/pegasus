/**
 * define import
 */
import type { Attachment } from 'svelte/attachments';

import { untrack } from 'svelte';

/**
 * define types
 */
export type Side = 'top' | 'right' | 'bottom' | 'left';
export type Align = 'start' | 'center' | 'end';

/** anything with a box: an element, or a virtual point (context menu) */
export interface Measurable {
    getBoundingClientRect(): DOMRect;
}

export interface PopperOptions {
    side?: Side;
    sideOffset?: number;
    align?: Align;
    alignOffset?: number;
    arrowPadding?: number;
    avoidCollisions?: boolean;
    collisionPadding?: number | Partial<Record<Side, number>>;
    sticky?: 'partial' | 'always';
    hideWhenDetached?: boolean;
    /** 'always' re-measures every animation frame (for anchors that move without scrolling) */
    updatePositionStrategy?: 'optimized' | 'always';
    /**
     * copy the content's computed z-index onto the wrapper, as Radix does (default true); base-ui's
     * positioner keeps its own z-index class instead
     */
    copyZIndex?: boolean;
}

interface Rect {
    x: number;
    y: number;
    width: number;
    height: number;
}

interface Placement {
    side: Side;
    align: Align;
}

/**
 * define variable
 */
const OPPOSITE: Record<Side, Side> = { top: 'bottom', bottom: 'top', left: 'right', right: 'left' };
const FLIP_ALIGN: Record<Align, Align> = { start: 'end', end: 'start', center: 'center' };

/**
 * x/y of the floating box for a placement (floating-ui's computeCoordsFromPlacement + offset middleware)
 */
function coordsFor(
    reference: Rect,
    floating: Rect,
    { side, align }: Placement,
    sideOffset: number,
    alignOffset: number,
): { x: number; y: number } {
    const vertical = side === 'top' || side === 'bottom';
    let x = reference.x + reference.width / 2 - floating.width / 2;
    let y = reference.y + reference.height / 2 - floating.height / 2;
    if (side === 'top') y = reference.y - floating.height - sideOffset;
    if (side === 'bottom') y = reference.y + reference.height + sideOffset;
    if (side === 'left') x = reference.x - floating.width - sideOffset;
    if (side === 'right') x = reference.x + reference.width + sideOffset;
    if (vertical) {
        if (align === 'start') x = reference.x;
        if (align === 'end') x = reference.x + reference.width - floating.width;
        x += align === 'end' ? -alignOffset : alignOffset;
    } else {
        if (align === 'start') y = reference.y;
        if (align === 'end') y = reference.y + reference.height - floating.height;
        y += align === 'end' ? -alignOffset : alignOffset;
    }
    return { x, y };
}

/**
 * how far each edge of the box sticks out of the padded viewport (positive = overflowing)
 */
function overflowOf(x: number, y: number, floating: Rect, padding: Record<Side, number>): Record<Side, number> {
    const viewportWidth = document.documentElement.clientWidth;
    const viewportHeight = document.documentElement.clientHeight;
    return {
        top: padding.top - y,
        left: padding.left - x,
        bottom: y + floating.height - (viewportHeight - padding.bottom),
        right: x + floating.width - (viewportWidth - padding.right),
    };
}

/**
 * Popper — Radix's positioning engine (floating-ui with offset, shift, flip, size, arrow, transformOrigin
 * and hide middleware), written for this project.
 *
 * The root creates one per overlay and shares it through context. The trigger (or Anchor part) attaches
 * `popper.anchor`, or sets `popper.virtualAnchor` for a point; the content renders a wrapper with
 * `data-radix-popper-content-wrapper`, `style={popper.wrapperStyle}` and `{@attach popper.floating(options)}`,
 * and puts `data-side={popper.placedSide}`, `data-align={popper.placedAlign}` and
 * `style:animation={popper.isPositioned ? undefined : 'none'}` on the content element inside it.
 */
export class Popper {
    /** the measured anchor: an element through `anchor`, or a virtual box */
    anchorElement = $state.raw<Measurable | null>(null);
    virtualAnchor = $state.raw<Measurable | null>(null);

    x = $state(0);
    y = $state(0);
    placedSide = $state<Side>('bottom');
    placedAlign = $state<Align>('center');
    isPositioned = $state(false);
    referenceHidden = $state(false);
    transformOrigin = $state('50% 0px');
    arrowX = $state<number | undefined>(undefined);
    arrowY = $state<number | undefined>(undefined);
    arrowHidden = $state(true);
    zIndex = $state<string | undefined>(undefined);

    #arrow: HTMLElement | null = null;

    /**
     * Attachment for the anchor element (usually the trigger).
     */
    readonly anchor: Attachment<HTMLElement> = (node) => {
        this.anchorElement = node;
        return () => {
            if (this.anchorElement === node) this.anchorElement = null;
        };
    };

    /**
     * Attachment for the arrow element (PopperArrow): measured to offset and aim the arrow.
     */
    readonly arrow: Attachment<HTMLElement> = (node) => {
        this.#arrow = node;
        return () => {
            if (this.#arrow === node) this.#arrow = null;
        };
    };

    /**
     * style of the `data-radix-popper-content-wrapper` element, exactly as Radix writes it
     */
    get wrapperStyle(): string {
        const transform = this.isPositioned
            ? `translate(${Math.round(this.x)}px, ${Math.round(this.y)}px)`
            : 'translate(0, -200%)';
        const hidden = this.referenceHidden ? ' visibility: hidden; pointer-events: none;' : '';
        const zIndex = this.zIndex ? ` z-index: ${this.zIndex};` : '';
        return `position: fixed; left: 0px; top: 0px; transform: ${transform}; min-width: max-content;${zIndex} --radix-popper-transform-origin: ${this.transformOrigin};${hidden}`;
    }

    /**
     * style of the arrow's wrapper <span> (Radix's PopperArrow)
     */
    get arrowStyle(): string {
        const side = this.placedSide;
        const base = OPPOSITE[side];
        const origin = { top: '', right: '0 0', bottom: 'center 0', left: '100% 0' }[side];
        const transform = {
            top: 'translateY(100%)',
            right: 'translateY(50%) rotate(90deg) translateX(-50%)',
            bottom: 'rotate(180deg)',
            left: 'translateY(50%) rotate(-90deg) translateX(50%)',
        }[side];
        const left = this.arrowX === undefined ? '' : ` left: ${this.arrowX}px;`;
        const top = this.arrowY === undefined ? '' : ` top: ${this.arrowY}px;`;
        return `position: absolute;${left}${top} ${base}: 0px; transform-origin: ${origin}; transform: ${transform};${this.arrowHidden ? ' visibility: hidden;' : ''}`;
    }

    /**
     * Attachment factory for the wrapper element. Positions it now, then on scroll, resize and size changes.
     */
    floating(options: () => PopperOptions): Attachment<HTMLElement> {
        return (wrapper) => {
            let frame = 0;
            let reobserve = 0;
            const update = () => this.#update(wrapper, untrack(options));
            const content = wrapper.firstElementChild as HTMLElement | null;
            if (content && untrack(options).copyZIndex !== false) this.zIndex = getComputedStyle(content).zIndex;

            /**
             * floating-ui's guard against update loops: when the anchor resized, the update sets
             * --radix-popper-anchor-width, which can resize the wrapper in the same frame, so the wrapper
             * is only observed again on the next frame
             */
            const resize = new ResizeObserver((entries) => {
                const anchor = this.virtualAnchor ?? this.anchorElement;
                if (entries.some((entry) => entry.target === anchor)) {
                    resize.unobserve(wrapper);
                    cancelAnimationFrame(reobserve);
                    reobserve = requestAnimationFrame(() => resize.observe(wrapper));
                }
                update();
            });
            resize.observe(wrapper);
            window.addEventListener('scroll', update, { capture: true, passive: true });
            window.addEventListener('resize', update);

            /**
             * define effect
             *
             * Re-position when the options or the anchor change; observe a real anchor element's size too.
             */
            $effect(() => {
                const anchor = this.virtualAnchor ?? this.anchorElement;
                options();
                untrack(update);
                if (anchor instanceof Element) {
                    resize.observe(anchor);
                    return () => resize.unobserve(anchor);
                }
            });

            if (untrack(options).updatePositionStrategy === 'always') {
                const tick = () => {
                    update();
                    frame = requestAnimationFrame(tick);
                };
                frame = requestAnimationFrame(tick);
            }

            return () => {
                cancelAnimationFrame(frame);
                cancelAnimationFrame(reobserve);
                resize.disconnect();
                window.removeEventListener('scroll', update, { capture: true });
                window.removeEventListener('resize', update);
                this.isPositioned = false;
            };
        };
    }

    /**
     * compute and store the position (the middleware chain, in Radix's order)
     */
    #update(wrapper: HTMLElement, options: PopperOptions) {
        const anchor = this.virtualAnchor ?? this.anchorElement;
        if (!anchor) return;
        const {
            side = 'bottom',
            sideOffset = 0,
            align = 'center',
            alignOffset = 0,
            arrowPadding = 0,
            avoidCollisions = true,
            collisionPadding = 0,
            sticky = 'partial',
            hideWhenDetached = false,
        } = options;
        const padding: Record<Side, number> =
            typeof collisionPadding === 'number'
                ? { top: collisionPadding, right: collisionPadding, bottom: collisionPadding, left: collisionPadding }
                : { top: 0, right: 0, bottom: 0, left: 0, ...collisionPadding };

        const anchorBox = anchor.getBoundingClientRect();
        const reference: Rect = { x: anchorBox.x, y: anchorBox.y, width: anchorBox.width, height: anchorBox.height };
        wrapper.style.setProperty('--radix-popper-anchor-width', `${reference.width}px`);
        wrapper.style.setProperty('--radix-popper-anchor-height', `${reference.height}px`);
        const wrapperBox = wrapper.getBoundingClientRect();
        const floating: Rect = { x: 0, y: 0, width: wrapperBox.width, height: wrapperBox.height };

        const arrowWidth = this.#arrow?.offsetWidth ?? 0;
        const arrowHeight = this.#arrow?.offsetHeight ?? 0;
        const mainOffset = sideOffset + arrowHeight;

        /** shift along the alignment axis to stay in view; 'partial' keeps it touching the anchor */
        const shifted = (placement: Placement) => {
            let { x, y } = coordsFor(reference, floating, placement, mainOffset, alignOffset);
            if (!avoidCollisions) return { x, y };
            const viewportWidth = document.documentElement.clientWidth;
            const viewportHeight = document.documentElement.clientHeight;
            if (placement.side === 'top' || placement.side === 'bottom') {
                let min = padding.left;
                let max = viewportWidth - padding.right - floating.width;
                if (sticky === 'partial') {
                    min = Math.max(Math.min(min, max), reference.x - floating.width);
                    max = Math.min(Math.max(max, min), reference.x + reference.width);
                }
                x = Math.min(Math.max(x, min), Math.max(min, max));
            } else {
                let min = padding.top;
                let max = viewportHeight - padding.bottom - floating.height;
                if (sticky === 'partial') {
                    min = Math.max(Math.min(min, max), reference.y - floating.height);
                    max = Math.min(Math.max(max, min), reference.y + reference.height);
                }
                y = Math.min(Math.max(y, min), Math.max(min, max));
            }
            return { x, y };
        };

        /** flip: the preferred side, then the opposite one, then the mirrored alignments; else the least bad */
        const initial: Placement = { side, align };
        let placement = initial;
        let coords = shifted(initial);
        if (avoidCollisions) {
            const candidates: Placement[] = [initial, { side: OPPOSITE[side], align }];
            if (align !== 'center')
                candidates.push({ side, align: FLIP_ALIGN[align] }, { side: OPPOSITE[side], align: FLIP_ALIGN[align] });
            let best: { placement: Placement; coords: { x: number; y: number }; score: number } | null = null;
            for (const candidate of candidates) {
                const candidateCoords = shifted(candidate);
                const overflow = overflowOf(candidateCoords.x, candidateCoords.y, floating, padding);
                const vertical = candidate.side === 'top' || candidate.side === 'bottom';
                const checked = [
                    overflow[candidate.side],
                    ...(candidate.align === 'center'
                        ? []
                        : vertical
                          ? [overflow.left, overflow.right]
                          : [overflow.top, overflow.bottom]),
                ];
                const score = checked.reduce((sum, value) => sum + Math.max(0, value), 0);
                if (score <= 0) {
                    best = { placement: candidate, coords: candidateCoords, score };
                    break;
                }
                if (!best || score < best.score) best = { placement: candidate, coords: candidateCoords, score };
            }
            if (best) ({ placement, coords } = best);
        }

        /** size: room left between the box and the padded viewport edge, as Radix's CSS variables */
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = document.documentElement.clientHeight;
        const vertical = placement.side === 'top' || placement.side === 'bottom';
        const availableHeight = vertical
            ? placement.side === 'bottom'
                ? viewportHeight - padding.bottom - coords.y
                : coords.y + floating.height - padding.top
            : viewportHeight - padding.top - padding.bottom;
        const availableWidth = vertical
            ? viewportWidth - padding.left - padding.right
            : placement.side === 'right'
              ? viewportWidth - padding.right - coords.x
              : coords.x + floating.width - padding.left;
        wrapper.style.setProperty('--radix-popper-available-width', `${Math.max(0, availableWidth)}px`);
        wrapper.style.setProperty('--radix-popper-available-height', `${Math.max(0, availableHeight)}px`);

        /**
         * arrow: floating-ui's arrow middleware, measured against the arrow's offset parent (whole pixels,
         * like floating-ui) and kept `arrowPadding` from the corners; it hides when it can't reach the centre
         */
        let arrowX: number | undefined;
        let arrowY: number | undefined;
        let arrowHidden = true;
        if (this.#arrow) {
            const parent = this.#arrow.offsetParent as HTMLElement | null;
            const length = vertical ? arrowWidth : arrowHeight;
            const clientSize =
                (vertical ? parent?.clientWidth : parent?.clientHeight) ||
                (vertical ? floating.width : floating.height);
            const referenceStart = vertical ? reference.x : reference.y;
            const referenceLength = vertical ? reference.width : reference.height;
            const floatingStart = vertical ? coords.x : coords.y;
            const floatingLength = vertical ? floating.width : floating.height;
            const endDiff = referenceLength + referenceStart - floatingStart - floatingLength;
            const startDiff = floatingStart - referenceStart;
            const largestPadding = clientSize / 2 - length / 2 - 1;
            const minPadding = Math.min(arrowPadding, largestPadding);
            const maxPadding = Math.min(arrowPadding, largestPadding);
            const center = clientSize / 2 - length / 2 + (endDiff / 2 - startDiff / 2);
            const offset = Math.min(Math.max(center, minPadding), clientSize - length - maxPadding);
            if (vertical) arrowX = offset;
            else arrowY = offset;
            arrowHidden = center - offset !== 0;
        }

        /** transform origin: the arrow tip, or the aligned edge next to the anchor */
        const usedArrowWidth = arrowHidden ? 0 : arrowWidth;
        const usedArrowHeight = arrowHidden ? 0 : arrowHeight;
        const noArrowAlign = { start: '0%', center: '50%', end: '100%' }[placement.align];
        const arrowXCenter = `${(arrowX ?? 0) + usedArrowWidth / 2}px`;
        const arrowYCenter = `${(arrowY ?? 0) + usedArrowWidth / 2}px`;
        const origin = {
            bottom: [arrowHidden ? noArrowAlign : arrowXCenter, `${-usedArrowHeight}px`],
            top: [arrowHidden ? noArrowAlign : arrowXCenter, `${floating.height + usedArrowHeight}px`],
            right: [`${-usedArrowHeight}px`, arrowHidden ? noArrowAlign : arrowYCenter],
            left: [`${floating.width + usedArrowHeight}px`, arrowHidden ? noArrowAlign : arrowYCenter],
        }[placement.side];

        this.x = coords.x;
        this.y = coords.y;
        this.placedSide = placement.side;
        this.placedAlign = placement.align;
        this.arrowX = arrowX;
        this.arrowY = arrowY;
        this.arrowHidden = arrowHidden;
        this.transformOrigin = origin.join(' ');
        this.referenceHidden =
            hideWhenDetached &&
            (reference.y + reference.height < 0 ||
                reference.y > viewportHeight ||
                reference.x + reference.width < 0 ||
                reference.x > viewportWidth);
        this.isPositioned = true;
    }
}

/**
 * Create a Popper. Call it during the overlay root's initialisation and share it through context.
 */
export function usePopper(): Popper {
    return new Popper();
}
