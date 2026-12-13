/**
 * define import
 */
import { router } from '@inertiajs/svelte';

import PinController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinController';

/**
 * define variable
 *
 * localStorage keys shared by every tab of the app: the time of the last user activity (so a busy tab keeps the
 * others unlocked) and the time the screen was last locked (so the other tabs follow to the lock screen).
 */
export const ACTIVITY_KEY = 'pegasus.lock:activity';
export const LOCKED_KEY = 'pegasus.lock:locked';

/**
 * lock the screen: the server keeps the session on the lock screen until the PIN is entered, then returns to `url`
 */
export function lockScreen(url: string): void {
    try {
        localStorage.setItem(LOCKED_KEY, String(Date.now()));
    } catch {
        /** storage unavailable: only this tab locks right away, the others on their next request */
    }
    router.post(PinController.lock.url(), { url });
}
