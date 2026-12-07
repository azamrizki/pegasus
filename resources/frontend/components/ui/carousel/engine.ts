/**
 * define types
 *
 * A hand-written port of embla-carousel 8.5 (the version ui.shadcn.com runs), keeping its physics: a fixed 60 Hz
 * integration step, friction-based scroll body, snap targets, drag force boost and the loop by translating
 * the slides that wrap around. The viewport is the root node and its first child the translated container.
 */
export type CarouselAlignment =
    | 'start'
    | 'center'
    | 'end'
    | ((viewSize: number, snapSize: number, index: number) => number);

export type CarouselEvent =
    | 'init'
    | 'pointerDown'
    | 'pointerUp'
    | 'slidesChanged'
    | 'slidesInView'
    | 'scroll'
    | 'select'
    | 'settle'
    | 'destroy'
    | 'reInit'
    | 'resize'
    | 'slideFocusStart'
    | 'slideFocus'
    | (string & {});

export type CarouselEventCallback = (api: CarouselApi, event: CarouselEvent) => void;

type PointerEventType = TouchEvent | MouseEvent;

export interface CarouselOptionsBase {
    align: CarouselAlignment;
    axis: 'x' | 'y';
    container: string | HTMLElement | null;
    slides: string | HTMLElement[] | NodeListOf<HTMLElement> | null;
    containScroll: false | 'trimSnaps' | 'keepSnaps';
    direction: 'ltr' | 'rtl';
    slidesToScroll: 'auto' | number;
    dragFree: boolean;
    dragThreshold: number;
    inViewThreshold: number | number[];
    loop: boolean;
    skipSnaps: boolean;
    duration: number;
    startIndex: number;
    watchDrag: boolean | ((api: CarouselApi, event: PointerEventType) => boolean | void);
    watchResize: boolean | ((api: CarouselApi, entries: ResizeObserverEntry[]) => boolean | void);
    watchSlides: boolean | ((api: CarouselApi, mutations: MutationRecord[]) => boolean | void);
    watchFocus: boolean | ((api: CarouselApi, event: FocusEvent) => boolean | void);
    active: boolean;
    breakpoints: Record<string, Partial<Omit<CarouselOptionsBase, 'breakpoints'>>>;
}

export type CarouselOptions = Partial<CarouselOptionsBase>;

export interface CarouselOptionsHandler {
    mergeOptions: <A extends object, B extends object>(a: A, b?: B) => A;
    optionsAtMedia: <T extends { breakpoints?: Record<string, object> }>(options: T) => T;
}

export interface CarouselPluginType {
    name: string;
    options: { active?: boolean; breakpoints?: Record<string, object> };
    init: (api: CarouselApi, optionsHandler: CarouselOptionsHandler) => void;
    destroy: () => void;
}

export interface CarouselApi {
    canScrollNext: () => boolean;
    canScrollPrev: () => boolean;
    containerNode: () => HTMLElement;
    internalEngine: () => CarouselEngine;
    destroy: () => void;
    off: (event: CarouselEvent, callback: CarouselEventCallback) => CarouselApi;
    on: (event: CarouselEvent, callback: CarouselEventCallback) => CarouselApi;
    emit: (event: CarouselEvent) => CarouselApi;
    plugins: () => Record<string, CarouselPluginType>;
    previousScrollSnap: () => number;
    reInit: (options?: CarouselOptions, plugins?: CarouselPluginType[]) => void;
    rootNode: () => HTMLElement;
    scrollNext: (jump?: boolean) => void;
    scrollPrev: (jump?: boolean) => void;
    scrollProgress: () => number;
    scrollSnapList: () => number[];
    scrollTo: (index: number, jump?: boolean) => void;
    selectedScrollSnap: () => number;
    slideNodes: () => HTMLElement[];
    slidesInView: () => number[];
    slidesNotInView: () => number[];
}

interface NodeRect {
    top: number;
    right: number;
    bottom: number;
    left: number;
    width: number;
    height: number;
}

type Edge = 'top' | 'right' | 'bottom' | 'left';

interface Vector {
    get: () => number;
    set: (n: Vector | number) => void;
    add: (n: Vector | number) => void;
    subtract: (n: Vector | number) => void;
}

interface Limit {
    min: number;
    max: number;
    length: number;
    constrain: (n: number) => number;
    reachedAny: (n: number) => boolean;
    reachedMax: (n: number) => boolean;
    reachedMin: (n: number) => boolean;
    removeOffset: (n: number) => number;
}

interface Counter {
    get: () => number;
    set: (n: number) => Counter;
    add: (n: number) => Counter;
    clone: () => Counter;
}

interface Target {
    distance: number;
    index: number;
}

type Engine = ReturnType<typeof createEngine>;

export type CarouselEngine = Engine;

/**
 * define variable
 */
const defaultOptions: CarouselOptionsBase = {
    align: 'center',
    axis: 'x',
    container: null,
    slides: null,
    containScroll: 'trimSnaps',
    direction: 'ltr',
    slidesToScroll: 1,
    inViewThreshold: 0,
    breakpoints: {},
    dragFree: false,
    dragThreshold: 10,
    loop: false,
    skipSnaps: false,
    duration: 25,
    startIndex: 0,
    active: true,
    watchDrag: true,
    watchResize: true,
    watchSlides: true,
    watchFocus: true,
};

/**
 * the last item of an array
 */
function arrayLast<T>(array: T[]): T {
    return array[arrayLastIndex(array)];
}

/**
 * the last index of an array (0 when empty)
 */
function arrayLastIndex<T>(array: T[]): number {
    return Math.max(0, array.length - 1);
}

/**
 * the indexes of an array
 */
function arrayKeys<T>(array: T[]): number[] {
    return Object.keys(array).map(Number);
}

/**
 * `n` consecutive numbers from `startAt`
 */
function arrayFromNumber(n: number, startAt = 0): number[] {
    return Array.from(Array(n), (_, i) => startAt + i);
}

/**
 * distance between two numbers
 */
function deltaAbs(valueB: number, valueA: number): number {
    return Math.abs(valueB - valueA);
}

/**
 * how far `valueB` overshoots `valueA`, relative to `valueB`
 */
function factorAbs(valueB: number, valueA: number): number {
    if (valueB === 0 || valueA === 0) return 0;
    if (Math.abs(valueB) <= Math.abs(valueA)) return 0;
    return Math.abs(deltaAbs(Math.abs(valueB), Math.abs(valueA)) / valueB);
}

/**
 * round to 2 decimals
 */
function roundToTwoDecimals(num: number): number {
    return Math.round(num * 100) / 100;
}

/**
 * plain object test (deep option merge)
 */
function isObject(subject: unknown): subject is Record<string, unknown> {
    return Object.prototype.toString.call(subject) === '[object Object]';
}

/**
 * deep merge of option objects
 */
function objectsMergeDeep(objectA: Record<string, unknown>, objectB: Record<string, unknown>): Record<string, unknown> {
    return [objectA, objectB].reduce<Record<string, unknown>>((merged, current) => {
        Object.keys(current).forEach((key) => {
            const valueA = merged[key];
            const valueB = current[key];
            merged[key] = isObject(valueA) && isObject(valueB) ? objectsMergeDeep(valueA, valueB) : valueB;
        });
        return merged;
    }, {});
}

/**
 * mouse events drag through the document, touch events through the root
 */
function isMouseEvent(event: PointerEventType): event is MouseEvent {
    return typeof MouseEvent !== 'undefined' && event instanceof MouseEvent;
}

/**
 * option merging and breakpoint (media query) resolution
 */
function createOptionsHandler(): CarouselOptionsHandler & {
    optionsMediaQueries: (list: { breakpoints?: object }[]) => MediaQueryList[];
} {
    /** merge b into a, deeply */
    const mergeOptions = <A extends object, B extends object>(a: A, b?: B): A =>
        objectsMergeDeep(a as Record<string, unknown>, (b ?? {}) as Record<string, unknown>) as A;

    /** apply the breakpoints whose media query matches */
    const optionsAtMedia = <T extends { breakpoints?: Record<string, object> }>(options: T): T => {
        const atMedia = options.breakpoints || {};
        const matched = Object.keys(atMedia)
            .filter((media) => window.matchMedia(media).matches)
            .reduce<object>((merged, media) => mergeOptions(merged, atMedia[media]), {});
        return mergeOptions(options, matched);
    };

    /** media query lists of every breakpoint, to re-init when one flips */
    const optionsMediaQueries = (list: { breakpoints?: object }[]) =>
        list.flatMap((options) => Object.keys(options.breakpoints || {})).map((query) => window.matchMedia(query));

    return { mergeOptions, optionsAtMedia, optionsMediaQueries };
}

/**
 * listeners that can all be removed at once
 */
function createEventStore() {
    let listeners: (() => void)[] = [];

    const self = {
        /** add a listener (passive by default) */
        add(
            node: EventTarget,
            type: string,
            handler: (event: never) => void,
            options: boolean | AddEventListenerOptions = { passive: true },
        ) {
            const listener = handler as EventListener;
            node.addEventListener(type, listener, options);
            listeners.push(() => node.removeEventListener(type, listener, options));
            return self;
        },
        /** remove every listener */
        clear() {
            listeners.forEach((remove) => remove());
            listeners = [];
        },
    };
    return self;
}

/**
 * the api's event emitter
 */
function createEventHandler() {
    let listeners: Partial<Record<string, CarouselEventCallback[]>> = {};
    let api: CarouselApi;

    const self = {
        /** bind the api passed to callbacks */
        init(carouselApi: CarouselApi) {
            api = carouselApi;
        },
        /** call every listener of an event */
        emit(event: CarouselEvent) {
            (listeners[event] || []).forEach((callback) => callback(api, event));
            return self;
        },
        /** add a listener */
        on(event: CarouselEvent, callback: CarouselEventCallback) {
            listeners[event] = (listeners[event] || []).concat([callback]);
            return self;
        },
        /** remove a listener */
        off(event: CarouselEvent, callback: CarouselEventCallback) {
            listeners[event] = (listeners[event] || []).filter((current) => current !== callback);
            return self;
        },
        /** remove all listeners */
        clear() {
            listeners = {};
        },
    };
    return self;
}

/**
 * a mutable number
 */
function createVector(initialValue: number): Vector {
    let value = initialValue;
    /** read a number or another vector */
    const normalize = (n: Vector | number) => (typeof n === 'number' ? n : n.get());
    return {
        get: () => value,
        set: (n) => void (value = normalize(n)),
        add: (n) => void (value += normalize(n)),
        subtract: (n) => void (value -= normalize(n)),
    };
}

/**
 * a [min, max] range with clamping and loop offset removal
 */
function createLimit(min = 0, max = 0): Limit {
    const length = Math.abs(min - max);
    /** below min */
    const reachedMin = (n: number) => n < min;
    /** above max */
    const reachedMax = (n: number) => n > max;
    /** outside the range */
    const reachedAny = (n: number) => reachedMin(n) || reachedMax(n);
    return {
        length,
        max,
        min,
        reachedMin,
        reachedMax,
        reachedAny,
        constrain: (n) => (!reachedAny(n) ? n : reachedMin(n) ? min : max),
        removeOffset: (n) => (!length ? n : n - length * Math.ceil((n - max) / length)),
    };
}

/**
 * a snap index that clamps, or wraps when looping
 */
function createCounter(max: number, start: number, loop: boolean): Counter {
    const { constrain } = createLimit(0, max);
    const loopEnd = max + 1;
    /** clamp or wrap */
    const withinLimit = (n: number) => (!loop ? constrain(n) : Math.abs((loopEnd + n) % loopEnd));
    let counter = withinLimit(start);
    const self: Counter = {
        get: () => counter,
        set: (n) => {
            counter = withinLimit(n);
            return self;
        },
        add: (n) => self.clone().set(counter + n),
        clone: () => createCounter(max, counter, loop),
    };
    return self;
}

/**
 * offset box of a node, relative to its offset parent
 */
function measureNode(node: HTMLElement): NodeRect {
    const { offsetTop, offsetLeft, offsetWidth, offsetHeight } = node;
    return {
        top: offsetTop,
        right: offsetLeft + offsetWidth,
        bottom: offsetTop + offsetHeight,
        left: offsetLeft,
        width: offsetWidth,
        height: offsetHeight,
    };
}

/**
 * the scroll axis: which edges and size to read, and the rtl sign
 */
function createAxis(axis: 'x' | 'y', contentDirection: 'ltr' | 'rtl') {
    const isRightToLeft = contentDirection === 'rtl';
    const isVertical = axis === 'y';
    const sign = !isVertical && isRightToLeft ? -1 : 1;
    const startEdge: Edge = isVertical ? 'top' : isRightToLeft ? 'right' : 'left';
    const endEdge: Edge = isVertical ? 'bottom' : isRightToLeft ? 'left' : 'right';
    return {
        scroll: (isVertical ? 'y' : 'x') as 'x' | 'y',
        cross: (isVertical ? 'x' : 'y') as 'x' | 'y',
        startEdge,
        endEdge,
        /** size along the axis */
        measureSize: (rect: NodeRect) => (isVertical ? rect.height : rect.width),
        /** apply the rtl sign */
        direction: (n: number) => n * sign,
    };
}

type Axis = ReturnType<typeof createAxis>;

/**
 * translate3d writer for the container or a looping slide
 */
function createTranslate(axis: Axis, node: HTMLElement) {
    const style = node.style;
    let previousTarget: number | null = null;
    let disabled = false;
    return {
        /** move to a location (skips unchanged values) */
        to(target: number) {
            if (disabled) return;
            const next = roundToTwoDecimals(axis.direction(target));
            if (next === previousTarget) return;
            style.transform = axis.scroll === 'x' ? `translate3d(${next}px,0px,0px)` : `translate3d(0px,${next}px,0px)`;
            previousTarget = next;
        },
        /** pause or resume writing */
        toggleActive(active: boolean) {
            disabled = !active;
        },
        /** remove the transform (and an empty style attribute) */
        clear() {
            if (disabled) return;
            style.transform = '';
            if (!node.getAttribute('style')) node.removeAttribute('style');
        },
    };
}

/**
 * fixed-step (60 Hz) animation loop with interpolated rendering
 */
function createAnimations(update: () => void, render: (alpha: number) => void) {
    const visibility = createEventStore();
    const fixedTimeStep = 1000 / 60;
    let lastTimeStamp: number | null = null;
    let accumulatedTime = 0;
    let animationId = 0;

    /** one frame: integrate in fixed steps, render the remainder */
    function animate(timeStamp: DOMHighResTimeStamp) {
        if (!animationId) return;
        if (!lastTimeStamp) {
            lastTimeStamp = timeStamp;
            update();
            update();
        }
        const elapsed = timeStamp - lastTimeStamp;
        lastTimeStamp = timeStamp;
        accumulatedTime += elapsed;
        while (accumulatedTime >= fixedTimeStep) {
            update();
            accumulatedTime -= fixedTimeStep;
        }
        render(accumulatedTime / fixedTimeStep);
        if (animationId) animationId = requestAnimationFrame(animate);
    }

    /** forget the clock (after the tab was hidden) */
    function reset() {
        lastTimeStamp = null;
        accumulatedTime = 0;
    }

    const self = {
        /** reset the clock when the document gets hidden */
        init() {
            visibility.add(document, 'visibilitychange', () => {
                if (document.hidden) reset();
            });
        },
        /** stop and drop listeners */
        destroy() {
            self.stop();
            visibility.clear();
        },
        /** start the loop if idle */
        start() {
            if (animationId) return;
            animationId = requestAnimationFrame(animate);
        },
        /** stop the loop */
        stop() {
            cancelAnimationFrame(animationId);
            reset();
            animationId = 0;
        },
        update,
        render,
    };
    return self;
}

/**
 * the moving body: velocity integration toward the target with duration and friction
 */
function createScrollBody(
    location: Vector,
    offsetLocation: Vector,
    previousLocation: Vector,
    target: Vector,
    baseDuration: number,
    baseFriction: number,
) {
    let scrollVelocity = 0;
    let scrollDirection = 0;
    let scrollDuration = baseDuration;
    let scrollFriction = baseFriction;
    let rawLocation = location.get();
    let rawLocationPrevious = 0;

    const self = {
        /** advance one step */
        seek() {
            const displacement = target.get() - location.get();
            let scrollDistance: number;
            if (!scrollDuration) {
                scrollVelocity = 0;
                previousLocation.set(target);
                location.set(target);
                scrollDistance = displacement;
            } else {
                previousLocation.set(location);
                scrollVelocity += displacement / scrollDuration;
                scrollVelocity *= scrollFriction;
                rawLocation += scrollVelocity;
                location.add(scrollVelocity);
                scrollDistance = rawLocation - rawLocationPrevious;
            }
            scrollDirection = Math.sign(scrollDistance);
            rawLocationPrevious = rawLocation;
            return self;
        },
        /** reached the target */
        settled: () => Math.abs(target.get() - offsetLocation.get()) < 0.001,
        duration: () => scrollDuration,
        direction: () => scrollDirection,
        velocity: () => scrollVelocity,
        /** back to the option's duration */
        useBaseDuration: () => self.useDuration(baseDuration),
        /** back to the default friction */
        useBaseFriction: () => self.useFriction(baseFriction),
        /** set the duration (0 = jump) */
        useDuration(n: number) {
            scrollDuration = n;
            return self;
        },
        /** set the friction */
        useFriction(n: number) {
            scrollFriction = n;
            return self;
        },
    };
    return self;
}

type ScrollBody = ReturnType<typeof createScrollBody>;

/**
 * rubber-band pull back when dragged past the first or last snap (no loop)
 */
function createScrollBounds(limit: Limit, location: Vector, target: Vector, scrollBody: ScrollBody, viewSize: number) {
    const pullBackThreshold = viewSize * 0.1;
    const edgeOffsetTolerance = viewSize * 0.5;
    const frictionLimit = createLimit(0.1, 0.99);
    let disabled = false;

    const self = {
        /** both location and target are out of bounds */
        shouldConstrain() {
            if (disabled) return false;
            return limit.reachedAny(target.get()) && limit.reachedAny(location.get());
        },
        /** pull the target back toward the edge */
        constrain(pointerDown: boolean) {
            if (!self.shouldConstrain()) return;
            const edge = limit.reachedMin(location.get()) ? 'min' : 'max';
            const diffToEdge = Math.abs(limit[edge] - location.get());
            const diffToTarget = target.get() - location.get();
            const friction = frictionLimit.constrain(diffToEdge / edgeOffsetTolerance);
            target.subtract(diffToTarget * friction);
            if (!pointerDown && Math.abs(diffToTarget) < pullBackThreshold) {
                target.set(limit.constrain(target.get()));
                scrollBody.useDuration(25).useBaseFriction();
            }
        },
        /** enable or disable */
        toggleActive(active: boolean) {
            disabled = !active;
        },
    };
    return self;
}

/**
 * snap search: which snap a distance lands on, and the shortest way round when looping
 */
function createScrollTarget(
    loop: boolean,
    scrollSnaps: number[],
    contentSize: number,
    limit: Limit,
    targetVector: Vector,
) {
    const { reachedAny, removeOffset, constrain } = limit;

    /** the smallest distance by absolute value */
    const minDistance = (distances: number[]) => distances.concat().sort((a, b) => Math.abs(a) - Math.abs(b))[0];

    /** shortest equivalent distance when looping, optionally in one direction */
    function shortcut(target: number, direction: number) {
        const targets = [target, target + contentSize, target - contentSize];
        if (!loop) return target;
        if (!direction) return minDistance(targets);
        const matching = targets.filter((t) => Math.sign(t) === direction);
        if (matching.length) return minDistance(matching);
        return arrayLast(targets) - contentSize;
    }

    /** the snap closest to a location */
    function findTargetSnap(target: number): Target {
        const distance = loop ? removeOffset(target) : constrain(target);
        const sorted = scrollSnaps
            .map((snap, index) => ({ diff: shortcut(snap - distance, 0), index }))
            .sort((d1, d2) => Math.abs(d1.diff) - Math.abs(d2.diff));
        return { index: sorted[0].index, distance };
    }

    return {
        shortcut,
        /** distance to a snap index */
        byIndex(index: number, direction: number): Target {
            return { index, distance: shortcut(scrollSnaps[index] - targetVector.get(), direction) };
        },
        /** where a distance ends, optionally snapped */
        byDistance(distance: number, snap: boolean): Target {
            const target = targetVector.get() + distance;
            const { index, distance: targetSnapDistance } = findTargetSnap(target);
            const reachedBound = !loop && reachedAny(target);
            if (!snap || reachedBound) return { index, distance };
            return { index, distance: distance + shortcut(scrollSnaps[index] - targetSnapDistance, 0) };
        },
    };
}

type ScrollTarget = ReturnType<typeof createScrollTarget>;

/**
 * groups slides per snap: a fixed count, or as many as fit the view ("auto")
 */
function createSlidesToScroll(
    axis: Axis,
    viewSize: number,
    slidesToScroll: 'auto' | number,
    loop: boolean,
    containerRect: NodeRect,
    slideRects: NodeRect[],
    startGap: number,
    endGap: number,
    pixelTolerance: number,
) {
    const { startEdge, endEdge, direction } = axis;

    /** groups of `size` */
    function byNumber<T>(array: T[], size: number): T[][] {
        return arrayKeys(array)
            .filter((i) => i % size === 0)
            .map((i) => array.slice(i, i + size));
    }

    /** groups that fit the view */
    function bySize<T>(array: T[]): T[][] {
        if (!array.length) return [];
        return arrayKeys(array)
            .reduce((groups: number[], rectB, index) => {
                const rectA = arrayLast(groups) || 0;
                const isFirst = rectA === 0;
                const isLast = rectB === arrayLastIndex(array);
                const edgeA = containerRect[startEdge] - slideRects[rectA][startEdge];
                const edgeB = containerRect[startEdge] - slideRects[rectB][endEdge];
                const gapA = !loop && isFirst ? direction(startGap) : 0;
                const gapB = !loop && isLast ? direction(endGap) : 0;
                const chunkSize = Math.abs(edgeB - gapB - (edgeA + gapA));
                if (index && chunkSize > viewSize + pixelTolerance) groups.push(rectB);
                if (isLast) groups.push(array.length);
                return groups;
            }, [])
            .map((currentSize, index, groups) => array.slice(Math.max(groups[index - 1] || 0), currentSize));
    }

    return {
        /** split an array per snap */
        groupSlides<T>(array: T[]): T[][] {
            return typeof slidesToScroll === 'number' ? byNumber(array, slidesToScroll) : bySize(array);
        },
    };
}

/**
 * clones-free loop: slides that must appear on the other side are translated by the content size
 */
function createSlideLooper(
    axis: Axis,
    viewSize: number,
    contentSize: number,
    slideSizes: number[],
    slideSizesWithGaps: number[],
    snaps: number[],
    scrollSnaps: number[],
    location: Vector,
    slides: HTMLElement[],
) {
    const roundingSafety = 0.5;
    const ascItems = arrayKeys(slideSizesWithGaps);
    const descItems = arrayKeys(slideSizesWithGaps).reverse();

    /** space left after removing some slides */
    const removeSlideSizes = (indexes: number[], from: number) =>
        indexes.reduce((a, i) => a - slideSizesWithGaps[i], from);

    /** slides needed to fill a gap */
    const slidesInGap = (indexes: number[], gap: number) =>
        indexes.reduce<number[]>((a, i) => (removeSlideSizes(a, gap) > 0 ? a.concat([i]) : a), []);

    /** loop points for slides that move to one edge */
    function findLoopPoints(indexes: number[], offset: number, isEndEdge: boolean) {
        const bounds = snaps.map((snap, index) => ({
            start: snap - slideSizes[index] + roundingSafety + offset,
            end: snap + viewSize - roundingSafety + offset,
        }));
        return indexes.map((index) => {
            const initial = isEndEdge ? 0 : -contentSize;
            const altered = isEndEdge ? contentSize : 0;
            const loopPoint = bounds[index][isEndEdge ? 'end' : 'start'];
            return {
                index,
                loopPoint,
                slideLocation: createVector(-1),
                translate: createTranslate(axis, slides[index]),
                target: () => (location.get() > loopPoint ? initial : altered),
            };
        });
    }

    const loopPoints = [
        ...findLoopPoints(slidesInGap(descItems, scrollSnaps[0]), contentSize, false),
        ...findLoopPoints(slidesInGap(ascItems, viewSize - scrollSnaps[0] - 1), -contentSize, true),
    ];

    return {
        loopPoints,
        /** looping only works when the other slides fill the view */
        canLoop: () =>
            loopPoints.every(
                ({ index }) =>
                    removeSlideSizes(
                        ascItems.filter((i) => i !== index),
                        viewSize,
                    ) <= 0.1,
            ),
        /** move each wrapping slide to its side */
        loop() {
            loopPoints.forEach(({ target, translate, slideLocation }) => {
                const shift = target();
                if (shift === slideLocation.get()) return;
                translate.to(shift);
                slideLocation.set(shift);
            });
        },
        /** remove the slides' transforms */
        clear() {
            loopPoints.forEach((loopPoint) => loopPoint.translate.clear());
        },
    };
}

/**
 * all measurements and moving parts of one activation (embla's Engine)
 */
function createEngine(
    root: HTMLElement,
    container: HTMLElement,
    slides: HTMLElement[],
    options: CarouselOptionsBase,
    eventHandler: ReturnType<typeof createEventHandler>,
) {
    const {
        align,
        axis: scrollAxis,
        direction,
        startIndex,
        loop,
        duration,
        dragFree,
        dragThreshold,
        inViewThreshold,
        skipSnaps,
        containScroll,
    } = options;
    const { watchResize, watchSlides, watchDrag, watchFocus } = options;

    /** measurements */
    const pixelTolerance = 2;
    const containerRect = measureNode(container);
    const slideRects = slides.map(measureNode);
    const axis = createAxis(scrollAxis, direction);
    const viewSize = axis.measureSize(containerRect);
    const containSnaps = !loop && !!containScroll;
    const readEdgeGap = loop || !!containScroll;

    /** slide sizes, with the gaps between them */
    const withEdgeGap = !!slideRects[0] && readEdgeGap;
    const startGap = withEdgeGap ? Math.abs(containerRect[axis.startEdge] - slideRects[0][axis.startEdge]) : 0;
    const endGap = withEdgeGap
        ? parseFloat(getComputedStyle(arrayLast(slides)).getPropertyValue(`margin-${axis.endEdge}`))
        : 0;
    const slideSizes = slideRects.map(axis.measureSize);
    const slideSizesWithGaps = slideRects
        .map((rect, index, rects) => {
            if (!index) return slideSizes[index] + startGap;
            if (index === arrayLastIndex(rects)) return slideSizes[index] + endGap;
            return rects[index + 1][axis.startEdge] - rect[axis.startEdge];
        })
        .map(Math.abs);

    const slidesToScroll = createSlidesToScroll(
        axis,
        viewSize,
        options.slidesToScroll,
        loop,
        containerRect,
        slideRects,
        startGap,
        endGap,
        pixelTolerance,
    );

    /** snaps: unaligned slide offsets, then aligned per group */
    const alignmentOf = (n: number, index: number) => {
        if (typeof align !== 'string') return align(viewSize, n, index);
        if (align === 'start') return 0;
        if (align === 'end') return viewSize - n;
        return (viewSize - n) / 2;
    };
    const alignments = slidesToScroll
        .groupSlides(slideRects)
        .map((rects) => Math.abs(arrayLast(rects)[axis.endEdge] - rects[0][axis.startEdge]))
        .map(alignmentOf);
    const snaps = slideRects.map((rect) => -Math.abs(containerRect[axis.startEdge] - rect[axis.startEdge]));
    const snapsAligned = slidesToScroll
        .groupSlides(snaps)
        .map((group) => group[0])
        .map((snap, index) => snap + alignments[index]);
    const contentSize = -arrayLast(snaps) + arrayLast(slideSizesWithGaps);

    /** contain scroll: clamp snaps into the scrollable range, dropping duplicates ("trimSnaps") */
    const containBounds = createLimit(-contentSize + viewSize, 0);
    const snapsBounded = snapsAligned
        .map((snapAligned, index) => {
            const { min, max } = containBounds;
            const snap = containBounds.constrain(snapAligned);
            if (!index) return max;
            if (index === arrayLastIndex(snapsAligned)) return min;
            if (deltaAbs(min, snap) <= 1) return min;
            if (deltaAbs(max, snap) <= 1) return max;
            return snap;
        })
        .map((bound) => parseFloat(bound.toFixed(3)));
    const scrollContainLimit = createLimit(
        snapsBounded.lastIndexOf(snapsBounded[0]),
        snapsBounded.indexOf(arrayLast(snapsBounded)) + 1,
    );
    const snapsContained =
        contentSize <= viewSize + pixelTolerance
            ? [containBounds.max]
            : containScroll === 'keepSnaps'
              ? snapsBounded
              : snapsBounded.slice(scrollContainLimit.min, scrollContainLimit.max);
    const scrollSnaps = containSnaps ? snapsContained : snapsAligned;
    const limit = createLimit(loop ? scrollSnaps[0] - contentSize : arrayLast(scrollSnaps), scrollSnaps[0]);

    /** indexes */
    const index = createCounter(arrayLastIndex(scrollSnaps), startIndex, loop);
    const indexPrevious = index.clone();
    const slideIndexes = arrayKeys(slides);

    /** shared vectors */
    const friction = 0.68;
    const startLocation = scrollSnaps[index.get()];
    const location = createVector(startLocation);
    const previousLocation = createVector(startLocation);
    const offsetLocation = createVector(startLocation);
    const target = createVector(startLocation);
    const scrollBody = createScrollBody(location, offsetLocation, previousLocation, target, duration, friction);
    const scrollTarget = createScrollTarget(loop, scrollSnaps, contentSize, limit, target);
    const scrollBounds = createScrollBounds(limit, offsetLocation, target, scrollBody, viewSize);
    const translate = createTranslate(axis, container);
    const slideLooper = createSlideLooper(
        axis,
        viewSize,
        contentSize,
        slideSizes,
        slideSizesWithGaps,
        snaps,
        scrollSnaps,
        offsetLocation,
        slides,
    );
    const eventStore = createEventStore();

    /** scroll looper: shift every vector by the content size when crossing the loop joint */
    const loopJoint = createLimit(limit.min + 0.1, limit.max + 0.1);
    const loopVectors = [location, offsetLocation, previousLocation, target];
    /** wrap the location around when it passes an end */
    function scrollLoop(dir: number) {
        const shouldLoop =
            dir === 1
                ? loopJoint.reachedMax(offsetLocation.get())
                : dir === -1
                  ? loopJoint.reachedMin(offsetLocation.get())
                  : false;
        if (!shouldLoop) return;
        const distance = contentSize * (dir * -1);
        loopVectors.forEach((vector) => vector.add(distance));
    }

    /** scroll progress 0..1 between the limits */
    const scrollProgress = (n: number) => (limit.length ? (n - limit.max) / -limit.length : 0);

    /** fixed-step update: rubber band, then integrate */
    function update() {
        if (!options.loop) scrollBounds.constrain(dragHandler.pointerDown());
        scrollBody.seek();
    }

    /** render: interpolate, emit scroll/settle, loop and translate */
    function render(alpha: number) {
        const shouldSettle = scrollBody.settled();
        const withinBounds = !scrollBounds.shouldConstrain();
        const hasSettled = loop ? shouldSettle : shouldSettle && withinBounds;
        if (hasSettled && !dragHandler.pointerDown()) {
            animation.stop();
            eventHandler.emit('settle');
        }
        if (!hasSettled) eventHandler.emit('scroll');
        offsetLocation.set(location.get() * alpha + previousLocation.get() * (1 - alpha));
        if (loop) {
            scrollLoop(scrollBody.direction());
            slideLooper.loop();
        }
        translate.to(offsetLocation.get());
    }

    const animation = createAnimations(update, render);

    /** move the target and start animating, emitting select when the snap changes */
    function scrollToTarget(next: Target) {
        const indexDiff = next.index !== index.get();
        target.add(next.distance);
        if (next.distance) {
            if (scrollBody.duration()) animation.start();
            else {
                animation.update();
                animation.render(1);
                animation.update();
            }
        }
        if (indexDiff) {
            indexPrevious.set(index.get());
            index.set(next.index);
            eventHandler.emit('select');
        }
    }

    const scrollTo = {
        /** scroll by a distance, optionally snapping */
        distance: (n: number, snap: boolean) => scrollToTarget(scrollTarget.byDistance(n, snap)),
        /** scroll to a snap index */
        index: (n: number, dir: number) => scrollToTarget(scrollTarget.byIndex(index.clone().set(n).get(), dir)),
    };

    /** which slides belong to each snap, for focus handling */
    const slideRegistry = (() => {
        const grouped = slidesToScroll.groupSlides(slideIndexes);
        if (scrollSnaps.length === 1) return [slideIndexes];
        if (!containSnaps || containScroll === 'keepSnaps') return grouped;
        return grouped.slice(scrollContainLimit.min, scrollContainLimit.max).map((group, i, groups) => {
            if (!i) return arrayFromNumber(arrayLast(groups[0]) + 1);
            if (i === arrayLastIndex(groups))
                return arrayFromNumber(arrayLastIndex(slideIndexes) - arrayLast(groups)[0] + 1, arrayLast(groups)[0]);
            return group;
        });
    })();

    const dragHandler = createDragHandler({
        axis,
        root,
        target,
        location,
        animation,
        scrollTo,
        scrollBody,
        scrollTarget,
        index,
        eventHandler,
        viewSize,
        dragFree,
        dragThreshold,
        skipSnaps,
        baseFriction: friction,
        watchDrag,
    });

    /** resize: re-init when the container or a slide changes size along the axis */
    const resizeHandler = (() => {
        let observer: ResizeObserver | undefined;
        let destroyed = false;
        return {
            /** observe on the next frame (after the first layout) */
            init(api: CarouselApi) {
                if (!watchResize) return;
                const readSize = (node: HTMLElement) => axis.measureSize(measureNode(node));
                const containerSize = readSize(container);
                const sizes = slides.map(readSize);
                observer = new ResizeObserver((entries) => {
                    if (typeof watchResize === 'function' && !watchResize(api, entries)) return;
                    for (const entry of entries) {
                        if (destroyed) return;
                        const isContainer = entry.target === container;
                        const slideIndex = slides.indexOf(entry.target as HTMLElement);
                        const lastSize = isContainer ? containerSize : sizes[slideIndex];
                        if (Math.abs(readSize(isContainer ? container : slides[slideIndex]) - lastSize) >= 0.5) {
                            api.reInit();
                            eventHandler.emit('resize');
                            break;
                        }
                    }
                });
                requestAnimationFrame(() => [container, ...slides].forEach((node) => observer?.observe(node)));
            },
            /** stop observing */
            destroy() {
                destroyed = true;
                observer?.disconnect();
            },
        };
    })();

    /** slides added or removed: re-init */
    const slidesHandler = (() => {
        let observer: MutationObserver | undefined;
        let destroyed = false;
        return {
            /** watch the container's children */
            init(api: CarouselApi) {
                if (!watchSlides) return;
                observer = new MutationObserver((mutations) => {
                    if (destroyed) return;
                    if (typeof watchSlides === 'function' && !watchSlides(api, mutations)) return;
                    if (mutations.some((mutation) => mutation.type === 'childList')) {
                        api.reInit();
                        eventHandler.emit('slidesChanged');
                    }
                });
                observer.observe(container, { childList: true });
            },
            /** stop watching */
            destroy() {
                observer?.disconnect();
                destroyed = true;
            },
        };
    })();

    /** slides in view, from an IntersectionObserver on the viewport */
    const slidesInView = (() => {
        const entries: Record<number, IntersectionObserverEntry> = {};
        let observer: IntersectionObserver | undefined;
        let destroyed = false;
        return {
            /** observe every slide */
            init() {
                observer = new IntersectionObserver(
                    (list) => {
                        if (destroyed) return;
                        list.forEach((entry) => (entries[slides.indexOf(entry.target as HTMLElement)] = entry));
                        eventHandler.emit('slidesInView');
                    },
                    { root: container.parentElement, threshold: inViewThreshold },
                );
                slides.forEach((slide) => observer?.observe(slide));
            },
            /** stop observing */
            destroy() {
                observer?.disconnect();
                destroyed = true;
            },
            /** indexes of slides in (or out of) view */
            get(inView = true) {
                return Object.keys(entries)
                    .map(Number)
                    .filter((i) => entries[i].isIntersecting === inView);
            },
        };
    })();

    /** focus moving into a slide by Tab scrolls its snap into view */
    const slideFocus = (() => {
        let lastTabPressTime = 0;
        return {
            /** listen for Tab and slide focus */
            init(api: CarouselApi) {
                if (!watchFocus) return;
                eventStore.add(
                    document,
                    'keydown',
                    (event: KeyboardEvent) => {
                        if (event.code === 'Tab') lastTabPressTime = new Date().getTime();
                    },
                    false,
                );
                slides.forEach((slide, slideIndex) => {
                    eventStore.add(
                        slide,
                        'focus',
                        (event: FocusEvent) => {
                            if (typeof watchFocus === 'function' && !watchFocus(api, event)) return;
                            if (new Date().getTime() - lastTabPressTime > 10) return;
                            eventHandler.emit('slideFocusStart');
                            root.scrollLeft = 0;
                            const group = slideRegistry.findIndex((current) => current.includes(slideIndex));
                            if (group < 0) return;
                            scrollBody.useDuration(0);
                            scrollTo.index(group, 0);
                            eventHandler.emit('slideFocus');
                        },
                        { passive: true, capture: true },
                    );
                });
            },
        };
    })();

    return {
        options,
        axis,
        animation,
        dragHandler,
        eventStore,
        index,
        indexPrevious,
        limit,
        location,
        offsetLocation,
        previousLocation,
        target,
        scrollBody,
        scrollBounds,
        scrollTarget,
        scrollTo,
        scrollProgress,
        scrollSnaps,
        scrollSnapList: scrollSnaps.map(scrollProgress),
        slideLooper,
        slideIndexes,
        slideRegistry,
        slidesInView,
        slideFocus,
        resizeHandler,
        slidesHandler,
        translate,
        containerRect,
        slideRects,
        ownerDocument: document,
        ownerWindow: window,
    };
}

/**
 * pointer drag: follows the pointer with light friction, then throws to a snap with a force boost
 */
function createDragHandler(deps: {
    axis: Axis;
    root: HTMLElement;
    target: Vector;
    location: Vector;
    animation: ReturnType<typeof createAnimations>;
    scrollTo: { distance: (n: number, snap: boolean) => void };
    scrollBody: ScrollBody;
    scrollTarget: ScrollTarget;
    index: Counter;
    eventHandler: ReturnType<typeof createEventHandler>;
    viewSize: number;
    dragFree: boolean;
    dragThreshold: number;
    skipSnaps: boolean;
    baseFriction: number;
    watchDrag: CarouselOptionsBase['watchDrag'];
}) {
    const { axis, root, target, location, animation, scrollTo, scrollBody, scrollTarget, index, eventHandler } = deps;
    const { dragFree, dragThreshold, skipSnaps, baseFriction, watchDrag } = deps;
    const focusNodes = ['INPUT', 'SELECT', 'TEXTAREA'];
    const nonPassive = { passive: false };
    const initEvents = createEventStore();
    const dragEvents = createEventStore();
    const goToNextThreshold = createLimit(50, 225).constrain(deps.viewSize * 0.2);
    const snapForceBoost = { mouse: 300, touch: 400 };
    const freeForceBoost = { mouse: 500, touch: 600 };
    const baseSpeed = dragFree ? 43 : 25;
    const logInterval = 170;

    let isMoving = false;
    let startScroll = 0;
    let startCross = 0;
    let pointerIsDown = false;
    let preventScroll = false;
    let preventClick = false;
    let isMouse = false;
    let startEvent: PointerEventType | undefined;
    let lastEvent: PointerEventType | undefined;

    /** client coordinate on the scroll (or cross) axis */
    function readPoint(event: PointerEventType, eventAxis?: 'x' | 'y') {
        const property = (eventAxis || axis.scroll) === 'x' ? 'clientX' : 'clientY';
        return (isMouseEvent(event) ? event : event.touches[0])[property];
    }

    /** pointer travel since the last move, restarting the velocity window every 170 ms */
    function trackMove(event: PointerEventType) {
        const diff = readPoint(event) - readPoint(lastEvent ?? event);
        const expired = event.timeStamp - (startEvent ?? event).timeStamp > logInterval;
        lastEvent = event;
        if (expired) startEvent = event;
        return diff;
    }

    /** release velocity (px/ms), 0 unless it was a flick */
    function trackUp(event: PointerEventType) {
        if (!startEvent || !lastEvent) return 0;
        const diffDrag = readPoint(lastEvent) - readPoint(startEvent);
        const diffTime = event.timeStamp - startEvent.timeStamp;
        const expired = event.timeStamp - lastEvent.timeStamp > logInterval;
        const force = diffDrag / diffTime;
        return diffTime && !expired && Math.abs(force) > 0.1 ? force : 0;
    }

    /** the distance a throw may travel: to the next snap unless it is a weak or free drag */
    function allowedForce(force: number, targetChanged: boolean) {
        const next = index.add(Math.sign(force) * -1);
        const baseForce = scrollTarget.byDistance(force, !dragFree).distance;
        if (dragFree || Math.abs(force) < goToNextThreshold) return baseForce;
        if (skipSnaps && targetChanged) return baseForce * 0.5;
        return scrollTarget.byIndex(next.get(), 0).distance;
    }

    /** listen for moves (document for the mouse) */
    function addDragEvents() {
        const node = isMouse ? document : root;
        dragEvents
            .add(node, 'touchmove', move, nonPassive)
            .add(node, 'touchend', up)
            .add(node, 'mousemove', move, nonPassive)
            .add(node, 'mouseup', up);
    }

    /** start a drag */
    function down(event: PointerEventType) {
        const isMouseEvt = isMouseEvent(event);
        isMouse = isMouseEvt;
        preventClick = dragFree && isMouseEvt && !(event as MouseEvent).buttons && isMoving;
        isMoving = deltaAbs(target.get(), location.get()) >= 2;
        if (isMouseEvt && (event as MouseEvent).button !== 0) return;
        if (focusNodes.includes((event.target as Element)?.nodeName || '')) return;
        pointerIsDown = true;
        startEvent = event;
        lastEvent = event;
        scrollBody.useFriction(0).useDuration(0);
        target.set(location);
        addDragEvents();
        startScroll = readPoint(event);
        startCross = readPoint(event, axis.cross);
        eventHandler.emit('pointerDown');
    }

    /** follow the pointer (touch must move mostly along the axis to take over) */
    function move(event: PointerEventType) {
        if (!isMouseEvent(event) && event.touches.length >= 2) return up(event);
        const diffScroll = deltaAbs(readPoint(event), startScroll);
        const diffCross = deltaAbs(readPoint(event, axis.cross), startCross);
        if (!preventScroll && !isMouse) {
            if (!event.cancelable) return up(event);
            preventScroll = diffScroll > diffCross;
            if (!preventScroll) return up(event);
        }
        const diff = trackMove(event);
        if (diffScroll > dragThreshold) preventClick = true;
        scrollBody.useFriction(0.3).useDuration(0.75);
        animation.start();
        target.add(axis.direction(diff));
        event.preventDefault();
    }

    /** release: throw toward the snap the force allows */
    function up(event: PointerEventType) {
        const currentLocation = scrollTarget.byDistance(0, false);
        const targetChanged = currentLocation.index !== index.get();
        const rawForce = trackUp(event) * (dragFree ? freeForceBoost : snapForceBoost)[isMouse ? 'mouse' : 'touch'];
        const force = allowedForce(axis.direction(rawForce), targetChanged);
        const forceFactor = factorAbs(rawForce, force);
        preventScroll = false;
        pointerIsDown = false;
        dragEvents.clear();
        scrollBody.useDuration(baseSpeed - 10 * forceFactor).useFriction(baseFriction + forceFactor / 50);
        scrollTo.distance(force, !dragFree);
        isMouse = false;
        eventHandler.emit('pointerUp');
    }

    /** swallow the click that ends a real drag */
    function click(event: MouseEvent) {
        if (!preventClick) return;
        event.stopPropagation();
        event.preventDefault();
        preventClick = false;
    }

    return {
        /** listen on the viewport */
        init(api: CarouselApi) {
            if (!watchDrag) return;
            /** start unless the watchDrag callback refuses */
            const downIfAllowed = (event: PointerEventType) => {
                if (typeof watchDrag === 'boolean' || watchDrag(api, event)) down(event);
            };
            initEvents
                .add(root, 'dragstart', (event: Event) => event.preventDefault(), nonPassive)
                .add(root, 'touchmove', () => undefined, nonPassive)
                .add(root, 'touchend', () => undefined)
                .add(root, 'touchstart', downIfAllowed)
                .add(root, 'mousedown', downIfAllowed)
                .add(root, 'touchcancel', up)
                .add(root, 'contextmenu', up)
                .add(root, 'click', click, true);
        },
        /** drop every listener */
        destroy() {
            initEvents.clear();
            dragEvents.clear();
        },
        pointerDown: () => pointerIsDown,
    };
}

/**
 * create a carousel on a viewport element (embla's EmblaCarousel)
 */
export function createCarousel(
    root: HTMLElement,
    userOptions?: CarouselOptions,
    userPlugins?: CarouselPluginType[],
): CarouselApi {
    const optionsHandler = createOptionsHandler();
    const mediaHandlers = createEventStore();
    const eventHandler = createEventHandler();
    const { mergeOptions, optionsAtMedia, optionsMediaQueries } = optionsHandler;

    let destroyed = false;
    let engine: Engine;
    let optionsBase = mergeOptions(defaultOptions);
    let options = optionsBase;
    let pluginList: CarouselPluginType[] = [];
    let pluginApis: Record<string, CarouselPluginType> = {};
    let activePlugins: CarouselPluginType[] = [];
    let container: HTMLElement;
    let slides: HTMLElement[];

    /** resolve the container (first child) and the slides (its children) */
    function storeElements() {
        const { container: userContainer, slides: userSlides } = options;
        const customContainer =
            typeof userContainer === 'string' ? root.querySelector<HTMLElement>(userContainer) : userContainer;
        container = customContainer || (root.children[0] as HTMLElement);
        const customSlides =
            typeof userSlides === 'string' ? container.querySelectorAll<HTMLElement>(userSlides) : userSlides;
        slides = Array.from(customSlides || (container.children as HTMLCollectionOf<HTMLElement>));
    }

    /** build the engine, dropping loop when the slides cannot fill the view */
    function buildEngine(engineOptions: CarouselOptionsBase): Engine {
        const next = createEngine(root, container, slides, engineOptions, eventHandler);
        if (engineOptions.loop && !next.slideLooper.canLoop()) return buildEngine({ ...engineOptions, loop: false });
        return next;
    }

    /** measure, start every handler and the plugins */
    function activate(withOptions?: CarouselOptions, withPlugins?: CarouselPluginType[]) {
        if (destroyed) return;
        optionsBase = mergeOptions(optionsBase, withOptions);
        options = optionsAtMedia(optionsBase);
        pluginList = withPlugins || pluginList;
        storeElements();
        engine = buildEngine(options);

        optionsMediaQueries([optionsBase, ...pluginList.map(({ options: pluginOptions }) => pluginOptions)]).forEach(
            (query) => mediaHandlers.add(query, 'change', () => reActivate()),
        );

        if (!options.active) return;

        engine.translate.to(engine.location.get());
        engine.animation.init();
        engine.slidesInView.init();
        engine.slideFocus.init(self);
        eventHandler.init(self);
        engine.resizeHandler.init(self);
        engine.slidesHandler.init(self);
        if (engine.options.loop) engine.slideLooper.loop();
        if (container.offsetParent && slides.length) engine.dragHandler.init(self);

        activePlugins = pluginList.filter((plugin) => optionsAtMedia(plugin.options).active !== false);
        activePlugins.forEach((plugin) => plugin.init(self, optionsHandler));
        pluginApis = pluginList.reduce<Record<string, CarouselPluginType>>(
            (map, plugin) => Object.assign(map, { [plugin.name]: plugin }),
            {},
        );
    }

    /** tear down the current activation */
    function deActivate() {
        engine.dragHandler.destroy();
        engine.eventStore.clear();
        engine.translate.clear();
        engine.slideLooper.clear();
        engine.resizeHandler.destroy();
        engine.slidesHandler.destroy();
        engine.slidesInView.destroy();
        engine.animation.destroy();
        activePlugins.forEach((plugin) => plugin.destroy());
        activePlugins = [];
        mediaHandlers.clear();
    }

    /** re-measure keeping the selected snap */
    function reActivate(withOptions?: CarouselOptions, withPlugins?: CarouselPluginType[]) {
        if (destroyed) return;
        const startIndex = self.selectedScrollSnap();
        deActivate();
        activate(mergeOptions({ startIndex }, withOptions), withPlugins);
        eventHandler.emit('reInit');
    }

    /** scroll to a snap (`direction` picks the way round when looping) */
    function scrollTo(index: number, jump?: boolean, direction?: number) {
        if (!options.active || destroyed) return;
        engine.scrollBody.useBaseFriction().useDuration(jump === true ? 0 : options.duration);
        engine.scrollTo.index(index, direction || 0);
    }

    const self: CarouselApi = {
        canScrollNext: () => engine.index.add(1).get() !== self.selectedScrollSnap(),
        canScrollPrev: () => engine.index.add(-1).get() !== self.selectedScrollSnap(),
        containerNode: () => container,
        internalEngine: () => engine,
        destroy() {
            if (destroyed) return;
            destroyed = true;
            mediaHandlers.clear();
            deActivate();
            eventHandler.emit('destroy');
            eventHandler.clear();
        },
        off(event, callback) {
            eventHandler.off(event, callback);
            return self;
        },
        on(event, callback) {
            eventHandler.on(event, callback);
            return self;
        },
        emit(event) {
            eventHandler.emit(event);
            return self;
        },
        plugins: () => pluginApis,
        previousScrollSnap: () => engine.indexPrevious.get(),
        reInit: reActivate,
        rootNode: () => root,
        scrollNext: (jump) => scrollTo(engine.index.add(1).get(), jump, -1),
        scrollPrev: (jump) => scrollTo(engine.index.add(-1).get(), jump, 1),
        scrollProgress: () => engine.scrollProgress(engine.location.get()),
        scrollSnapList: () => engine.scrollSnapList,
        scrollTo: (index, jump) => scrollTo(index, jump),
        selectedScrollSnap: () => engine.index.get(),
        slideNodes: () => slides,
        slidesInView: () => engine.slidesInView.get(),
        slidesNotInView: () => engine.slidesInView.get(false),
    };

    activate(userOptions, userPlugins);
    setTimeout(() => eventHandler.emit('init'), 0);
    return self;
}
