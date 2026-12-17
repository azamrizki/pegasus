/**
 * ScreenLock — whether this tab shows the lock overlay (layouts/parts/LockScreen.svelte, mounted by AppLayout). The
 * server keeps the session locked (PinService); this only covers the open page until the PIN is entered. It is
 * only ever set in the browser (utils/lock.ts, IdleLock, the overlay itself), so the one shared instance never
 * carries state between server renders.
 */
export class ScreenLock {
    locked = $state(false);
}

/**
 * define export
 */
export const screenLock = new ScreenLock();
