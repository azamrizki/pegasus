/**
 * define import
 */
import type { ConfirmOptions } from '@/frontend/stores/confirm.svelte';

import { getConfirmContext } from '@/frontend/stores/confirm.svelte';

/**
 * define types
 */
export type { ConfirmOptions };

/**
 * useConfirm — ask the user through the AlertDialog AppLayout mounts. Call it during component init (it reads
 * the layout's context); the returned function resolves to true when the user confirms. Outside AppLayout it
 * falls back to the browser's confirm().
 *
 * ```ts
 * const confirm = useConfirm();
 *
 * async function destroy(row: Operator) {
 *     const ok = await confirm({
 *         title: t('operator.confirm.archiveTitle'),
 *         description: t('operator.confirm.archiveDescription'),
 *         confirmText: t('operator.confirm.archiveConfirm'),
 *         variant: 'destructive',
 *         pin: true, // the route has the `pin.confirm` middleware
 *     });
 *     if (ok) router.delete(`/operator/${row.id}`);
 * }
 * ```
 */
export function useConfirm(): (options: ConfirmOptions) => Promise<boolean> {
    let state: ReturnType<typeof getConfirmContext> | null = null;
    try {
        state = getConfirmContext();
    } catch {
        state = null;
    }

    if (state) return state.open;

    return (options: ConfirmOptions) =>
        Promise.resolve(
            typeof window !== 'undefined' &&
                window.confirm([options.title, options.description].filter(Boolean).join('\n\n')),
        );
}
