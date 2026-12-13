/**
 * define import
 */
import type { ComboboxAnchorRef } from '@/frontend/components/form/controls/combobox';

/**
 * A reactive box for the element ComboboxContent should anchor to (shadcn's useComboboxAnchor, a React ref):
 * `<ComboboxChips bind:ref={anchor.current}>` and `<ComboboxContent {anchor}>`.
 */
export function useComboboxAnchor(): ComboboxAnchorRef {
    let current = $state<HTMLElement | null>(null);
    return {
        get current() {
            return current;
        },
        set current(node) {
            current = node;
        },
    };
}
