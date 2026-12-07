/**
 * define import
 */
import type { ExternalToast } from '@/frontend/components/ui/sonner';

import { toast as sonner } from '@/frontend/components/ui/sonner';

/**
 * define types
 */
export interface Toast {
    /** a plain toast */
    (title: string, description?: string, options?: ExternalToast): void;
    success: (title: string, description?: string, options?: ExternalToast) => void;
    error: (title: string, description?: string, options?: ExternalToast) => void;
    warning: (title: string, description?: string, options?: ExternalToast) => void;
    info: (title: string, description?: string, options?: ExternalToast) => void;
    /** hide one toast, or all of them */
    dismiss: (id?: number | string) => void;
}

/**
 * useToast — short-lived feedback on the outcome of an action, shown by the Toaster mounted in AppLayout.
 * Toasts only appear when called in the browser (event handlers, request callbacks); on the server they are
 * ignored, so no request sees another one's toasts.
 *
 * ```ts
 * const toast = useToast();
 * toast.success(t('operator.saved'));
 * toast.error(t('common.exportFailed'), error.message);
 * ```
 */
export function useToast(): Toast {
    return Object.assign(
        (title: string, description?: string, options?: ExternalToast) => {
            sonner(title, { description, ...options });
        },
        {
            success: (title: string, description?: string, options?: ExternalToast) => {
                sonner.success(title, { description, ...options });
            },
            error: (title: string, description?: string, options?: ExternalToast) => {
                sonner.error(title, { description, ...options });
            },
            warning: (title: string, description?: string, options?: ExternalToast) => {
                sonner.warning(title, { description, ...options });
            },
            info: (title: string, description?: string, options?: ExternalToast) => {
                sonner.info(title, { description, ...options });
            },
            dismiss: (id?: number | string) => {
                sonner.dismiss(id);
            },
        },
    );
}
