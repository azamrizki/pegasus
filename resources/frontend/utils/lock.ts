/**
 * define import
 */
import { page, router } from '@inertiajs/svelte';

import PinController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/PinController';
import { screenLock } from '@/frontend/stores/lock.svelte';
import { xsrfHeaders } from '@/frontend/utils/echo';

/**
 * define variable
 *
 * localStorage keys shared by every tab of the app: the time of the last user activity (so a busy tab keeps the
 * others unlocked), the time the screen was last locked (so the other tabs cover their page too) and the time it
 * was last unlocked (so they uncover it again).
 */
export const ACTIVITY_KEY = 'pegasus.lock:activity';
export const LOCKED_KEY = 'pegasus.lock:locked';
export const UNLOCKED_KEY = 'pegasus.lock:unlocked';

/**
 * whether the screen can be locked: the operator set a PIN, and no superadmin is signed in as them (the PIN would be
 * the operator's, not the superadmin's; the server refuses it too)
 */
export function canLock(): boolean {
    return Boolean(page.props.auth.pin) && !page.props.auth.impersonator;
}

/**
 * lock the screen in place: the server locks the session (a JSON call) and the lock overlay covers the open page
 * until the PIN is entered. When that call fails, the classic way runs: the lock screen page, then back to `url`.
 */
export async function lockScreen(url: string): Promise<void> {
    tell(LOCKED_KEY);
    try {
        const response = await fetch(PinController.lock.url(), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...xsrfHeaders() },
            body: '{}',
        });
        if (response.ok) {
            screenLock.locked = true;
            return;
        }
    } catch {
        /** offline or blocked: fall back to the lock screen page */
    }
    router.post(PinController.lock.url(), { url });
}

/**
 * write the time under a shared key, so the other tabs hear of it (their `storage` event)
 */
export function tell(key: string): void {
    try {
        localStorage.setItem(key, String(Date.now()));
    } catch {
        /** storage unavailable: only this tab knows, the others find out on their next request */
    }
}
