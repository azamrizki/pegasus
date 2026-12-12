<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Attachment } from 'svelte/attachments';
    import type { HTMLAttributes } from 'svelte/elements';

    import { FocusGroup } from '@/frontend/lib/ui/navigation-menu/focusGroup';

    import { getNavigationMenuContext, setFocusGroupContext } from '@/frontend/lib/ui/navigation-menu/context';

    /**
     * define types
     *
     * Like Radix, the `<ul>` sits in a relatively positioned `<div>`: the Indicator's track.
     */
    interface Props extends HTMLAttributes<HTMLUListElement> {
        ref?: HTMLUListElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const menu = getNavigationMenuContext();
    setFocusGroupContext(new FocusGroup(() => menu.dir));

    /**
     * define variable
     */
    const track: Attachment<HTMLElement> = (node) => {
        menu.indicatorTrack = node;
        return () => {
            if (menu.indicatorTrack === node) menu.indicatorTrack = null;
        };
    };
</script>

<div style="position: relative;" {@attach track}>
    <ul
        bind:this={ref}
        dir={menu.dir}
        data-orientation={menu.orientation}
        data-slot="navigation-menu-list"
        class={['ui-navigation-menu-list', 'group', className]}
        {...rest}
    >
        {@render children?.()}
    </ul>
</div>
