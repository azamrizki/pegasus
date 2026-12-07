/**
 * define import
 */
import { onMount } from 'svelte';

/**
 * define variable
 *
 * ui.shadcn.com renders one <Toaster position="top-center" /> in its root layout and the sonner examples
 * only call toast(). The demos stand in for that layout: every mounted sonner demo registers here and
 * only the first one renders the Toaster, so the Showcase page (both demos at once) shows each toast once.
 */
const owners: symbol[] = $state([]);

/**
 * define export
 */
export function useSiteToaster(): { readonly active: boolean } {
    const key = Symbol('sonner-demo');

    onMount(() => {
        owners.push(key);
        return () => {
            owners.splice(owners.indexOf(key), 1);
        };
    });

    return {
        get active() {
            return owners[0] === key;
        },
    };
}
