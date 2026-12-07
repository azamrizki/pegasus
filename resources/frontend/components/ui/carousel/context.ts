/**
 * define import
 */
import type { CarouselApi } from './engine';

import { createContext } from 'svelte';

/**
 * define types
 */
export type CarouselOrientation = 'horizontal' | 'vertical';

export interface CarouselContext {
    readonly api: CarouselApi | undefined;
    readonly orientation: CarouselOrientation;
    readonly canScrollPrev: boolean;
    readonly canScrollNext: boolean;
    carouselRef: (node: HTMLElement) => () => void;
    scrollPrev: () => void;
    scrollNext: () => void;
}

/**
 * define export
 */
export const [getCarouselContext, setCarouselContext] = createContext<CarouselContext>();
