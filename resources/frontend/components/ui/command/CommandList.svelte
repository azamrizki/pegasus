<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCommandContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        label?: string;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { label = 'Suggestions', ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const command = getCommandContext();

    /**
     * define variable
     */
    let height = $state<string | undefined>();

    /**
     * register the sizer with the root and publish its height as --cmdk-list-height (cmdk), for animations
     */
    function sizer(node: HTMLDivElement) {
        command.listInner = node;
        let frame = 0;
        const observer = new ResizeObserver(() => {
            frame = requestAnimationFrame(() => {
                height = `${node.offsetHeight.toFixed(1)}px`;
            });
        });
        observer.observe(node);
        return () => {
            cancelAnimationFrame(frame);
            observer.disconnect();
            if (command.listInner === node) command.listInner = null;
        };
    }
</script>

<div
    bind:this={ref}
    data-slot="command-list"
    class={['ui-command-list', className]}
    {...rest}
    {...{ 'cmdk-list': '' }}
    role="listbox"
    tabindex="-1"
    aria-activedescendant={command.selectedItemId}
    aria-label={label}
    id={command.listId}
    style:--cmdk-list-height={height}
>
    <div {...{ 'cmdk-list-sizer': '' }} {@attach sizer}>
        {@render children?.()}
    </div>
</div>
