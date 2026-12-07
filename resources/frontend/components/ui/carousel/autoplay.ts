/**
 * define import
 */
import type { CarouselApi, CarouselOptionsHandler, CarouselPluginType } from './engine';

/**
 * define types
 *
 * A port of embla-carousel-autoplay 8.5: scrolls to the next snap every `delay` ms (to the first one after the
 * last), stops on drag or slide focus when `stopOnInteraction`, and pauses while the document is hidden.
 */
export interface AutoplayOptions {
    active: boolean;
    breakpoints: Record<string, Partial<Omit<AutoplayOptions, 'breakpoints'>>>;
    delay: number | ((scrollSnaps: number[], api: CarouselApi) => number[]);
    jump: boolean;
    playOnInit: boolean;
    stopOnFocusIn: boolean;
    stopOnInteraction: boolean;
    stopOnMouseEnter: boolean;
    stopOnLastSnap: boolean;
    rootNode: null | ((root: HTMLElement) => HTMLElement | null);
}

export interface AutoplayPlugin extends CarouselPluginType {
    play: (jump?: boolean) => void;
    stop: () => void;
    reset: () => void;
    isPlaying: () => boolean;
    timeUntilNext: () => number | null;
}

/**
 * define variable
 */
const defaultOptions: AutoplayOptions = {
    active: true,
    breakpoints: {},
    delay: 4000,
    jump: false,
    playOnInit: true,
    stopOnFocusIn: true,
    stopOnInteraction: true,
    stopOnMouseEnter: false,
    stopOnLastSnap: false,
    rootNode: null,
};

/**
 * create an autoplay plugin; pass it in the carousel's `plugins`
 */
export function Autoplay(userOptions: Partial<AutoplayOptions> = {}): AutoplayPlugin {
    let options: AutoplayOptions;
    let api: CarouselApi;
    let destroyed = false;
    let delay: number[] = [];
    let timerStartTime: number | null = null;
    let timerId = 0;
    let autoplayActive = false;
    let mouseIsOver = false;
    let playOnDocumentVisible = false;
    let jump = false;

    /** start the timer for the current snap's delay */
    function setTimer() {
        window.clearTimeout(timerId);
        timerId = window.setTimeout(next, delay[api.selectedScrollSnap()]);
        timerStartTime = new Date().getTime();
        api.emit('autoplay:timerset');
    }

    /** cancel the timer */
    function clearTimer() {
        window.clearTimeout(timerId);
        timerId = 0;
        timerStartTime = null;
        api.emit('autoplay:timerstopped');
    }

    /** play, or wait for the document to become visible */
    function startAutoplay() {
        if (destroyed) return;
        if (documentIsHidden()) {
            playOnDocumentVisible = true;
            return;
        }
        if (!autoplayActive) api.emit('autoplay:play');
        setTimer();
        autoplayActive = true;
    }

    /** stop playing */
    function stopAutoplay() {
        if (destroyed) return;
        if (autoplayActive) api.emit('autoplay:stop');
        clearTimer();
        autoplayActive = false;
    }

    /** pause while hidden, resume when shown again */
    function visibilityChange() {
        if (documentIsHidden()) {
            playOnDocumentVisible = autoplayActive;
            return stopAutoplay();
        }
        if (playOnDocumentVisible) startAutoplay();
    }

    /** the document is in a background tab */
    function documentIsHidden() {
        return document.visibilityState === 'hidden';
    }

    /** a drag stops autoplay */
    function pointerDown() {
        if (!mouseIsOver) stopAutoplay();
    }

    /** the end of a drag resumes it (only without stopOnInteraction) */
    function pointerUp() {
        if (!mouseIsOver) startAutoplay();
    }

    /** hovering stops it (stopOnMouseEnter) */
    function mouseEnter() {
        mouseIsOver = true;
        stopAutoplay();
    }

    /** leaving resumes it (stopOnMouseEnter without stopOnInteraction) */
    function mouseLeave() {
        mouseIsOver = false;
        startAutoplay();
    }

    /** go to the next snap, wrapping to the first */
    function next() {
        const nextIndex = api.internalEngine().index.clone().add(1).get();
        const kill = options.stopOnLastSnap && nextIndex === api.scrollSnapList().length - 1;
        if (api.canScrollNext()) api.scrollNext(jump);
        else api.scrollTo(0, jump);
        api.emit('autoplay:select');
        if (kill) return stopAutoplay();
        startAutoplay();
    }

    const self: AutoplayPlugin = {
        name: 'autoplay',
        options: userOptions,
        init(carouselApi: CarouselApi, optionsHandler: CarouselOptionsHandler) {
            api = carouselApi;
            const { mergeOptions, optionsAtMedia } = optionsHandler;
            options = optionsAtMedia(mergeOptions(defaultOptions, userOptions));
            if (api.scrollSnapList().length <= 1) return;

            jump = options.jump;
            destroyed = false;
            delay =
                typeof options.delay === 'number'
                    ? api.scrollSnapList().map(() => options.delay as number)
                    : options.delay(api.scrollSnapList(), api);

            const { eventStore, options: engineOptions } = api.internalEngine();
            const isDraggable = !!engineOptions.watchDrag;
            const root = (options.rootNode && options.rootNode(api.rootNode())) || api.rootNode();

            eventStore.add(document, 'visibilitychange', visibilityChange);
            if (isDraggable) api.on('pointerDown', pointerDown);
            if (isDraggable && !options.stopOnInteraction) api.on('pointerUp', pointerUp);
            if (options.stopOnMouseEnter) eventStore.add(root, 'mouseenter', mouseEnter);
            if (options.stopOnMouseEnter && !options.stopOnInteraction) eventStore.add(root, 'mouseleave', mouseLeave);
            if (options.stopOnFocusIn) api.on('slideFocusStart', stopAutoplay);
            if (options.stopOnFocusIn && !options.stopOnInteraction)
                eventStore.add(api.containerNode(), 'focusout', startAutoplay);
            if (options.playOnInit) startAutoplay();
        },
        destroy() {
            api.off('pointerDown', pointerDown).off('pointerUp', pointerUp).off('slideFocusStart', stopAutoplay);
            stopAutoplay();
            destroyed = true;
            autoplayActive = false;
        },
        play(jumpOverride?: boolean) {
            if (typeof jumpOverride !== 'undefined') jump = jumpOverride;
            startAutoplay();
        },
        stop() {
            if (autoplayActive) stopAutoplay();
        },
        reset() {
            if (autoplayActive) startAutoplay();
        },
        isPlaying: () => autoplayActive,
        timeUntilNext() {
            if (!timerStartTime) return null;
            return delay[api.selectedScrollSnap()] - (new Date().getTime() - timerStartTime);
        },
    };
    return self;
}
