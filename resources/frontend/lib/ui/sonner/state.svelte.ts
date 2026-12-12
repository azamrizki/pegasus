/**
 * define import
 */
import type { Component } from 'svelte';
import type {
    ExternalToast,
    PromiseData,
    PromiseIExtendedResult,
    PromiseT,
    ToastContent,
    ToastT,
    ToastToDismiss,
} from '@/frontend/types/components/ui/sonner';

import { onMount } from 'svelte';

/**
 * define types
 */
type Subscriber = (toast: ToastT | ToastToDismiss) => void;

type CreateData = ExternalToast & {
    message?: ToastContent;
    type?: ToastT['type'];
    promise?: PromiseT;
    jsx?: ToastT['jsx'];
};

type Unwrap<Data> = { unwrap: () => Promise<Data> };

/**
 * define variable
 *
 * sonner's ToastState, as in 2.0.8 (2.0.7 plus bug fixes: `toast()` updates a toast with the same id,
 * a dismissed id can be reused, the history is capped, a Toaster mounted late gets the active toasts): a
 * browser-global observer every Toaster subscribes to. Toasts only enter it from `toast()` calls, which
 * run in event handlers; on the server it stays empty (calls are ignored), so no request can see another
 * request's toasts.
 */
const MAX_HISTORY_SIZE = 100;
const isBrowser = typeof window !== 'undefined';
let toastsCounter = 1;

/**
 * the id a toast was given, otherwise the next one from the counter
 */
function getToastId(data?: { id?: number | string }): number | string {
    return typeof data?.id === 'number' || (data?.id?.length ?? 0) > 0
        ? (data!.id as number | string)
        : toastsCounter++;
}

/**
 * a fetch Response (or lookalike) the promise resolved with
 */
function isHttpResponse(data: unknown): data is Response {
    return (
        !!data &&
        typeof data === 'object' &&
        'ok' in data &&
        typeof data.ok === 'boolean' &&
        'status' in data &&
        typeof data.status === 'number'
    );
}

class Observer {
    subscribers: Subscriber[] = [];
    toasts: Array<ToastT | ToastToDismiss> = [];
    dismissedToasts = new Set<number | string>();
    pendingDismissals = new Map<number | string, number>();

    /**
     * register a Toaster; it gets every toast that is still active right away
     */
    subscribe = (subscriber: Subscriber) => {
        this.subscribers.push(subscriber);
        this.getActiveToasts().forEach((toast) => subscriber(toast));
        return () => {
            const index = this.subscribers.indexOf(subscriber);
            this.subscribers.splice(index, 1);
        };
    };

    /**
     * send a toast (or a dismissal) to every Toaster
     */
    publish = (data: ToastT) => {
        this.subscribers.forEach((subscriber) => subscriber(data));
    };

    /**
     * publish a new toast and keep it in the history
     */
    addToast = (data: ToastT) => {
        this.publish(data);
        this.toasts = [...this.toasts, data];
        this.trimHistory();
    };

    /**
     * keep the history bounded without dropping a toast that is still on screen
     */
    trimHistory = () => {
        let toRemove = this.toasts.length - MAX_HISTORY_SIZE;
        if (toRemove <= 0) return;
        this.toasts = this.toasts.filter((toast) => {
            if (toRemove > 0 && this.dismissedToasts.has(toast.id)) {
                this.dismissedToasts.delete(toast.id);
                toRemove--;
                return false;
            }
            return true;
        });
    };

    /**
     * create a toast, or update the one with the same id that is still on screen
     */
    create = (data: CreateData): number | string => {
        const { message, ...rest } = data;
        const id = getToastId(data);
        if (!isBrowser) return id;
        const pendingDismissal = this.pendingDismissals.get(id);
        if (pendingDismissal !== undefined) {
            cancelAnimationFrame(pendingDismissal);
            this.pendingDismissals.delete(id);
            this.dismissedToasts.delete(id);
        }
        const wasDismissed = this.dismissedToasts.has(id);
        const dismissible = data.dismissible === undefined ? true : data.dismissible;
        if (wasDismissed) {
            this.dismissedToasts.delete(id);
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        }
        const alreadyExists = wasDismissed ? undefined : this.toasts.find((toast) => toast.id === id);
        if (alreadyExists) {
            this.toasts = this.toasts.map((toast) => {
                if (toast.id !== id) return toast;
                this.publish({ ...toast, ...data, id, title: message });
                return { ...toast, ...data, id, dismissible, title: message };
            });
        } else {
            this.addToast({ title: message, ...rest, dismissible, id });
        }
        return id;
    };

    /**
     * dismiss one toast, or every active toast when no id is given
     */
    dismiss = (id?: number | string) => {
        if (!isBrowser) return id as number | string;
        if (id === undefined || id === null) {
            this.getActiveToasts().forEach((toast) => {
                this.dismissedToasts.add(toast.id);
                this.subscribers.forEach((subscriber) => subscriber({ id: toast.id, dismiss: true }));
            });
            return id as unknown as number | string;
        }
        this.dismissedToasts.add(id);
        const alreadyPending = this.pendingDismissals.get(id);
        if (alreadyPending !== undefined) cancelAnimationFrame(alreadyPending);
        this.pendingDismissals.set(
            id,
            requestAnimationFrame(() => {
                this.pendingDismissals.delete(id);
                this.subscribers.forEach((subscriber) => subscriber({ id, dismiss: true }));
            }),
        );
        return id;
    };

    /**
     * a plain toast; `type: undefined` resets the type of a toast it updates
     */
    message = (message: ToastContent, data?: ExternalToast) => this.create({ ...data, message, type: undefined });

    /**
     * an error toast
     */
    error = (message: ToastContent, data?: ExternalToast) => this.create({ ...data, message, type: 'error' });

    /**
     * a success toast
     */
    success = (message: ToastContent, data?: ExternalToast) => this.create({ ...data, type: 'success', message });

    /**
     * an info toast
     */
    info = (message: ToastContent, data?: ExternalToast) => this.create({ ...data, type: 'info', message });

    /**
     * a warning toast
     */
    warning = (message: ToastContent, data?: ExternalToast) => this.create({ ...data, type: 'warning', message });

    /**
     * a loading toast: it stays until it is updated or dismissed
     */
    loading = (message: ToastContent, data?: ExternalToast) => this.create({ ...data, type: 'loading', message });

    /**
     * a loading toast that turns into a success or error toast when the promise settles
     */
    promise = <ToastData>(
        promise: PromiseT<ToastData>,
        data?: PromiseData<ToastData>,
    ): ((string | number) & Unwrap<ToastData>) | Unwrap<ToastData> | undefined => {
        if (!data) return;
        let id: number | string | undefined = undefined;
        if (data.loading !== undefined) {
            id = this.create({
                ...data,
                promise,
                type: 'loading',
                message: data.loading,
                description: typeof data.description !== 'function' ? data.description : undefined,
            });
        }
        const p = Promise.resolve(promise instanceof Function ? promise() : promise);
        let shouldDismiss = id !== undefined;
        let result: ['resolve', ToastData] | ['reject', unknown];

        /**
         * turn a promise message (string, extended object or function) into toast settings
         */
        const settle = async (type: 'success' | 'error', value: unknown, payload: unknown) => {
            const promiseData = typeof value === 'function' ? await value(payload) : value;
            const description =
                typeof data.description === 'function' ? await data.description(payload) : data.description;
            const isExtendedResult = typeof promiseData === 'object' && promiseData !== null;
            const toastSettings = isExtendedResult
                ? (promiseData as PromiseIExtendedResult)
                : { message: promiseData as ToastContent };
            this.create({ id, type, description, ...toastSettings });
        };

        const originalPromise = p
            .then(async (response) => {
                result = ['resolve', response];
                if (isHttpResponse(response) && !response.ok) {
                    shouldDismiss = false;
                    await settle('error', data.error, `HTTP error! status: ${response.status}`);
                } else if (response instanceof Error) {
                    shouldDismiss = false;
                    await settle('error', data.error, response);
                } else if (data.success !== undefined) {
                    shouldDismiss = false;
                    await settle('success', data.success, response);
                }
            })
            .catch(async (error) => {
                result = ['reject', error];
                if (data.error !== undefined) {
                    shouldDismiss = false;
                    await settle('error', data.error, error);
                }
            })
            .finally(() => {
                if (shouldDismiss) {
                    this.dismiss(id);
                    id = undefined;
                }
                void data.finally?.call(data);
            });

        const unwrap = () =>
            new Promise<ToastData>((resolve, reject) =>
                originalPromise
                    .then(() => (result[0] === 'reject' ? reject(result[1]) : resolve(result[1])))
                    .catch(reject),
            );
        if (typeof id !== 'string' && typeof id !== 'number') return { unwrap };
        return Object.assign(id, { unwrap });
    };

    /**
     * a toast that renders a component of its own; it gets the toast id as a prop
     */
    custom = (jsx: Component<{ id: number | string }>, data?: ExternalToast) => {
        const id = getToastId(data);
        this.create({ ...data, jsx, id, type: undefined });
        return id;
    };

    /**
     * every toast that has not been dismissed
     */
    getActiveToasts = () => this.toasts.filter((toast) => !this.dismissedToasts.has(toast.id));
}

export const ToastState = new Observer();

/**
 * define export
 *
 * `toast()` and its variants, the same API sonner exports.
 */
export const toast = Object.assign(
    (message: ToastContent, data?: ExternalToast) => ToastState.message(message, data),
    {
        success: ToastState.success,
        info: ToastState.info,
        warning: ToastState.warning,
        error: ToastState.error,
        custom: ToastState.custom,
        message: ToastState.message,
        promise: ToastState.promise,
        dismiss: ToastState.dismiss,
        loading: ToastState.loading,
    },
    {
        getHistory: () => ToastState.toasts,
        getToasts: () => ToastState.getActiveToasts(),
    },
);

/**
 * sonner's useSonner(): the toasts currently on screen, kept up to date while the caller is mounted
 */
export function useSonner(): { readonly toasts: ToastT[] } {
    let activeToasts = $state.raw<ToastT[]>([]);

    onMount(() =>
        ToastState.subscribe((toast) => {
            setTimeout(() => {
                if ('dismiss' in toast && toast.dismiss) {
                    activeToasts = activeToasts.filter((t) => t.id !== toast.id);
                    return;
                }
                const item = toast as ToastT;
                const index = activeToasts.findIndex((t) => t.id === item.id);
                activeToasts =
                    index !== -1
                        ? [
                              ...activeToasts.slice(0, index),
                              { ...activeToasts[index], ...item },
                              ...activeToasts.slice(index + 1),
                          ]
                        : [item, ...activeToasts];
            });
        }),
    );

    return {
        get toasts() {
            return activeToasts;
        },
    };
}
