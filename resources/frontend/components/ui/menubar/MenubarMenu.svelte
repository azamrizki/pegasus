<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { Menu } from '@/frontend/components/core/menu';

    import { getMenubarContext, setMenubarMenuContext } from '@/frontend/lib/ui/menubar/context';

    /**
     * define types
     *
     * Radix's Menubar.Menu: one non-modal menu of the bar, open while the bar's value is its own.
     * It renders no element.
     */
    interface Props {
        value?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { value: valueProp, children }: Props = $props();

    /**
     * define injection
     */
    const menubar = getMenubarContext();

    /**
     * define variable
     */
    const id = $props.id();
    const value = $derived(valueProp || id);
    const open = $derived(menubar.value === value);
    let trigger = $state.raw<HTMLElement | null>(null);
    let wasKeyboardTriggerOpen = false;

    /**
     * define injection
     */
    setMenubarMenuContext({
        get value() {
            return value;
        },
        triggerId: `${id}-trigger`,
        contentId: `${id}-content`,
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        get wasKeyboardTriggerOpen() {
            return wasKeyboardTriggerOpen;
        },
        set wasKeyboardTriggerOpen(next) {
            wasKeyboardTriggerOpen = next;
        },
    });

    /**
     * define effect
     *
     * Radix forgets the keyboard opening once the menu closes (a plain flag, no state is written).
     */
    $effect(() => {
        if (!open) wasKeyboardTriggerOpen = false;
    });
</script>

<Menu {open} onOpenChange={(next) => !next && menubar.onMenuClose()} modal={false} dir={menubar.dir}>
    {@render children?.()}
</Menu>
