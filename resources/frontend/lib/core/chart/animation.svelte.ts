/**
 * define import
 */
import type { AnimationActive, AnimationEasing } from '@/frontend/types/components/core/chart';

import { createEasing } from './util';

/**
 * define types
 */
export interface AnimationOptions {
    isAnimationActive: AnimationActive;
    animationBegin: number;
    animationDuration: number;
    animationEasing: AnimationEasing;
}

/**
 * true when the user asked for reduced motion: Settings > Preferences > Animations (`<html data-motion="reduced">`,
 * which follows the system's setting until one is chosen) or the system's setting itself
 */
export function prefersReducedMotion(): boolean {
    if (typeof window === 'undefined') return false;
    if (document.documentElement.dataset.motion === 'reduced') return true;
    return typeof window.matchMedia === 'function' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Animation clock of one graphical item: recharts' JavascriptAnimate.
 *
 * `track(target)` starts a run towards a new geometry; `frame(target)` tells the renderer what to draw now:
 * the geometry it animates from and the eased progress `t` (0..1). Between a geometry change and the next
 * animation frame, `frame` already returns t = 0, so the new geometry never flashes before it animates.
 * Like recharts, a geometry only becomes the start of a morph once its own run drew a frame, so the
 * 320x200 first layout never morphs into the measured one: that stays a plain draw-in.
 * With isAnimationActive="auto" (the default) and prefers-reduced-motion, or on the server, t is always 1.
 */
export class ChartAnimation<T> {
    readonly #options: () => AnimationOptions;
    #t = $state(1);
    #from: T | undefined = undefined;
    #target: T | undefined = undefined;
    /** whether the run towards #target got past its first frame; only then is it a shape to morph from */
    #progressed = false;
    /** whether a later geometry replaced the first one drawn (see `redraws`) */
    #redrawn = false;
    readonly #redraws: (previous: T, next: T) => boolean;
    #frame = 0;
    #timer: ReturnType<typeof setTimeout> | undefined;

    /**
     * `redraws` tells whether `next` replacing `previous` counts as a redraw (any new geometry by default)
     */
    constructor(options: () => AnimationOptions, redraws: (previous: T, next: T) => boolean = (a, b) => a !== b) {
        this.#options = options;
        this.#redraws = redraws;
    }

    /** whether this run animates at all */
    get enabled(): boolean {
        const active = this.#options().isAnimationActive;
        if (active === 'auto') return typeof window !== 'undefined' && !prefersReducedMotion();
        return active;
    }

    /**
     * geometry to start from and eased progress for `target`; `redrawn` tells whether an earlier geometry
     * was drawn before it (recharts' previous-points ref is set, which drops Area's reveal clip)
     */
    frame(target: T): { from: T | undefined; t: number; redrawn: boolean } {
        const t = this.#t;
        const changed = target !== this.#target;
        const redrawn = changed ? this.#replaces(target) : this.#redrawn;
        if (!this.enabled) return { from: undefined, t: 1, redrawn };
        if (changed) return { from: this.#progressed ? this.#target : undefined, t: 0, redrawn };
        return { from: this.#from, t, redrawn };
    }

    /**
     * begin a run towards `target`, from the previous target
     */
    track(target: T): void {
        if (target === this.#target) return;
        this.#from = this.#progressed ? this.#target : undefined;
        this.#redrawn = this.#replaces(target);
        this.#target = target;
        this.#progressed = false;
        this.#stop();
        if (!this.enabled) return;
        const { animationBegin, animationDuration, animationEasing } = this.#options();
        const ease = createEasing(animationEasing);
        const run = () => {
            let start: number | undefined;
            const step = (now: number) => {
                start ??= now;
                const elapsed = Math.min((now - start) / animationDuration, 1);
                if (elapsed > 0) this.#progressed = true;
                this.#t = ease(elapsed);
                if (elapsed < 1) this.#frame = requestAnimationFrame(step);
            };
            this.#frame = requestAnimationFrame(step);
        };
        if (animationBegin > 0) this.#timer = setTimeout(run, animationBegin);
        else run();
    }

    /**
     * whether `target` makes the item redrawn: it was already, or `target` changes the drawn values
     */
    #replaces(target: T): boolean {
        return (
            this.#redrawn || (this.#target !== undefined && target !== undefined && this.#redraws(this.#target, target))
        );
    }

    /**
     * cancel the current run; on the server (SSR teardown) no frame was ever requested
     */
    #stop(): void {
        if (typeof cancelAnimationFrame === 'function') cancelAnimationFrame(this.#frame);
        clearTimeout(this.#timer);
    }

    /**
     * stop for good (component destroyed)
     */
    destroy(): void {
        this.#stop();
    }
}
