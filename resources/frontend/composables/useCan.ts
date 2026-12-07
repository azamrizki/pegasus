/**
 * define import
 */
import { page } from '@inertiajs/svelte';

/**
 * useCan — the only permission check in the frontend, backed by the `auth.can` map shared by
 * HandleInertiaRequests. A superadmin is served the whole catalogue server-side, so the check needs no bypass.
 *
 * ```ts
 * const can = useCan();
 * if (can('operator.update')) { ... }
 * ```
 */
export function useCan(): (ability: string) => boolean {
    return (ability: string): boolean => page.props.auth?.can?.[ability] === true;
}
