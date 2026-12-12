/**
 * define import
 */
import type { MessageScrollerController } from './controller.svelte';

import { createContext } from 'svelte';

/**
 * define export
 *
 * One controller per MessageScrollerProvider, shared with the frame, viewport, content, items and button.
 */
export const [getMessageScrollerContext, setMessageScrollerContext] = createContext<MessageScrollerController>();
