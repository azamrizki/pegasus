<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { CarouselOrientation } from '@/frontend/lib/ui/carousel/context';
    import type { CarouselApi, CarouselOptions, CarouselPluginType } from '@/frontend/lib/ui/carousel/engine';

    import { untrack } from 'svelte';
    import { setCarouselContext } from '@/frontend/lib/ui/carousel/context';
    import { createCarousel } from '@/frontend/lib/ui/carousel/engine';

    /**
     * define types
     *
     * `opts` and `plugins` are embla's options and plugins; `setApi` receives the api once the viewport is mounted
     * (shadcn's embla-carousel-react wiring).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        opts?: CarouselOptions;
        plugins?: CarouselPluginType[];
        orientation?: CarouselOrientation;
        setApi?: (api: CarouselApi) => void;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { orientation = 'horizontal', opts, plugins = [], setApi, ref = $bindable(null), class: className, children, onkeydowncapture, ...rest }: Props = $props();

    /**
     * define variable
     *
     * `appliedOptions` / `appliedPlugins` are what the instance runs with, so a changed prop only re-inits when
     * it really differs (embla-react compares options by value and plugins by name and options).
     */
    let api = $state.raw<CarouselApi>();
    let canScrollPrev = $state(false);
    let canScrollNext = $state(false);
    const options = $derived<CarouselOptions>({ ...opts, axis: orientation === 'horizontal' ? 'x' : 'y' });
    let appliedOptions: CarouselOptions = {};
    let appliedPlugins: CarouselPluginType[] = [];

    /**
     * define injection
     */
    setCarouselContext({
        get api() {
            return api;
        },
        get orientation() {
            return orientation;
        },
        get canScrollPrev() {
            return canScrollPrev;
        },
        get canScrollNext() {
            return canScrollNext;
        },
        carouselRef: mountViewport,
        scrollPrev,
        scrollNext,
    });

    /**
     * mirror the instance's scroll ability
     */
    function onSelect(instance: CarouselApi) {
        canScrollPrev = instance.canScrollPrev();
        canScrollNext = instance.canScrollNext();
    }

    /**
     * scroll one snap back
     */
    function scrollPrev() {
        api?.scrollPrev();
    }

    /**
     * scroll one snap forward
     */
    function scrollNext() {
        api?.scrollNext();
    }

    /**
     * ArrowLeft / ArrowRight scroll the carousel (captured, so it works from any focused slide content)
     */
    function handleKeydownCapture(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydowncapture?.(event);
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            scrollPrev();
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            scrollNext();
        }
    }

    /**
     * equal options by value (functions by source), like embla-react's areOptionsEqual
     */
    function sameOptions(a: object, b: object): boolean {
        const keysA = Object.keys(a);
        const keysB = Object.keys(b);
        if (keysA.length !== keysB.length) return false;
        const serialize = (value: unknown) => JSON.stringify(value, (_, inner) => (typeof inner === 'function' ? String(inner) : inner));
        return serialize(Object.entries(a).sort()) === serialize(Object.entries(b).sort());
    }

    /**
     * create the instance on the viewport (CarouselContent's outer element) and destroy it on unmount
     */
    function mountViewport(node: HTMLElement) {
        const instance = untrack(() => {
            appliedOptions = options;
            appliedPlugins = plugins;
            return createCarousel(node, options, plugins);
        });
        api = instance;
        untrack(() => setApi?.(instance));
        onSelect(instance);
        instance.on('reInit', onSelect);
        instance.on('select', onSelect);

        return () => {
            instance.off('select', onSelect);
            instance.destroy();
            if (api === instance) api = undefined;
        };
    }

    /**
     * re-init the instance when `opts`, `orientation` or `plugins` change
     */
    function syncOptions(next: CarouselOptions, nextPlugins: CarouselPluginType[]) {
        return () => {
            const instance = untrack(() => api);
            if (!instance) return;
            const pluginsChanged =
                nextPlugins.length !== appliedPlugins.length ||
                nextPlugins.some((plugin, index) => plugin.name !== appliedPlugins[index]?.name || !sameOptions(plugin.options, appliedPlugins[index].options));
            if (pluginsChanged) {
                appliedPlugins = nextPlugins;
                appliedOptions = next;
                instance.reInit(next, nextPlugins);
            } else if (!sameOptions(next, appliedOptions)) {
                appliedOptions = next;
                instance.reInit(next);
            }
        };
    }
</script>

<div
    bind:this={ref}
    onkeydowncapture={handleKeydownCapture}
    class={['ui-carousel', className]}
    role="region"
    aria-roledescription="carousel"
    data-slot="carousel"
    {...rest}
    {@attach syncOptions(options, plugins)}
>
    {@render children?.()}
</div>
