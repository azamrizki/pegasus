/**
 * define import
 */
import type { IconName } from '@/frontend/components/ui/icon';

import { createContext } from 'svelte';

/**
 * define types
 */
export interface ConfirmOptions {
    title: string;
    description?: string;
    /** a small print line under the description, after a lock icon (what the PIN and limits mean) */
    note?: string;
    /** confirm button text; defaults to `common.confirm` */
    confirmText?: string;
    /** icon before the confirm button text */
    confirmIcon?: IconName;
    /** cancel button text; defaults to `common.cancel` */
    cancelText?: string;
    /** `destructive` paints the confirm button red (delete, archive, revoke) */
    variant?: 'default' | 'destructive';
    /**
     * a sensitive action behind the `pin.confirm` middleware: an operator with a PIN must enter it, and the
     * dialog checks it on the server before it resolves `true`
     */
    pin?: boolean;
}

/**
 * ConfirmState — the state behind the one AlertDialog AppLayout mounts (port of helios stores/confirm.ts).
 * `open()` shows it and returns a promise settled by the user's choice. One instance per layout, shared
 * through context, so concurrent SSR requests never share a dialog.
 */
export class ConfirmState {
    isOpen = $state(false);
    options = $state<ConfirmOptions>({ title: '' });
    /** the PIN typed into the dialog, its server error and whether it is being checked */
    pin = $state('');
    pinError = $state<string | null>(null);
    checking = $state(false);

    #resolve: ((value: boolean) => void) | null = null;

    /**
     * show the dialog; a dialog still waiting for an answer is cancelled first
     */
    open = (options: ConfirmOptions): Promise<boolean> => {
        this.#settle(false);
        this.options = options;
        this.pin = '';
        this.pinError = null;
        this.checking = false;
        this.isOpen = true;

        return new Promise<boolean>((resolve) => {
            this.#resolve = resolve;
        });
    };

    /**
     * the user confirmed
     */
    confirm = () => {
        this.isOpen = false;
        this.#settle(true);
    };

    /**
     * the user cancelled, pressed Escape or clicked outside
     */
    cancel = () => {
        this.isOpen = false;
        this.#settle(false);
    };

    /**
     * resolve the pending promise once
     */
    #settle(value: boolean) {
        this.#resolve?.(value);
        this.#resolve = null;
    }
}

/**
 * define export
 */
export const [getConfirmContext, setConfirmContext] = createContext<ConfirmState>();
