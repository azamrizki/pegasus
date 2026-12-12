/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export type ImageLoadingStatus = 'idle' | 'loading' | 'loaded' | 'error';

export interface AvatarContext {
    readonly status: ImageLoadingStatus;
    setStatus: (status: ImageLoadingStatus) => void;
}

/**
 * define export
 */
export const [getAvatarContext, setAvatarContext] = createContext<AvatarContext>();
