/**
 * define import
 */
import type { Platform } from '@/frontend/utils/shortcut';

import { page } from '@inertiajs/svelte';
import { formatShortcut, hasCommandKey, matchShortcut, shortcutKeys } from '@/frontend/utils/shortcut';

/**
 * define types
 */
export interface Shortcut {
    /** `apple` (⌘) or `other` (Ctrl), from the `platform` prop HandleInertiaRequests shares */
    readonly platform: Platform;
    /** the shortcut as one string: `⇧⌘P` / `Ctrl+Shift+P` */
    label: (shortcut: string) => string;
    /** the keys one by one, for a KbdGroup: ['⌘', '↵'] / ['Ctrl', 'Enter'] */
    keys: (shortcut: string) => string[];
    /** whether a keydown is the shortcut on this platform */
    match: (event: KeyboardEvent, shortcut: string) => boolean;
    /** whether an event holds the command key (⌘ / Ctrl), e.g. ⌘-click */
    command: (event: MouseEvent | KeyboardEvent) => boolean;
}

/**
 * useShortcut — keyboard shortcuts that follow the operator's platform: written once as `mod+enter`, shown and
 * matched as ⌘↵ on macOS and iOS, Ctrl+Enter on Windows and Linux. The platform is the shared `platform` prop,
 * so the server render already shows the right keys (no flash after hydration). Show a shortcut with
 * `<KbdShortcut keys="mod+enter" />`, or `label()` where only text fits (menu shortcuts, tooltips).
 *
 * ```ts
 * const shortcut = useShortcut();
 * function onKeydown(event: KeyboardEvent) {
 *     if (shortcut.match(event, 'mod+s')) { event.preventDefault(); save(); }
 * }
 * shortcut.label('mod+shift+p'); // '⇧⌘P' or 'Ctrl+Shift+P'
 * ```
 */
export function useShortcut(): Shortcut {
    const platform = (): Platform => (page.props.platform === 'apple' ? 'apple' : 'other');

    return {
        get platform() {
            return platform();
        },
        label: (shortcut) => formatShortcut(shortcut, platform()),
        keys: (shortcut) => shortcutKeys(shortcut, platform()),
        match: (event, shortcut) => matchShortcut(event, shortcut, platform()),
        command: (event) => hasCommandKey(event, platform()),
    };
}
