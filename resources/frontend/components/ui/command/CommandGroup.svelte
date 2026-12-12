<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';

    import { getCommandContext, setCommandGroupContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     *
     * A group hides (`hidden`) while the search matches none of its items.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'value'> {
        heading?: string | Snippet;
        value?: string;
        forceMount?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { heading, value: valueProp, forceMount = false, ref = $bindable(null), class: className, children, ...rest }: Props = $props();

    /**
     * define injection
     */
    const command = getCommandContext();

    /**
     * define variable
     */
    const id = $props.id();
    const headingId = `${id}-heading`;
    let headingText = $state<string | undefined>();
    const render = $derived(forceMount || !command.shouldFilter || !command.search || command.isGroupVisible(id));

    /**
     * cmdk writes the group's value (its `value`, else its heading text) to data-value; with neither, the
     * attribute reads "undefined", as on ui.shadcn.com
     */
    const groupValue = $derived(valueProp !== undefined ? valueProp.trim() : typeof heading === 'string' ? heading.trim() : headingText);

    setCommandGroupContext({
        id,
        get forceMount() {
            return forceMount;
        },
    });

    /**
     * define effect
     */
    $effect(() => command.registerGroup(id));

    /**
     * read a snippet heading's text for the group's value
     */
    function trackHeading(node: HTMLDivElement) {
        headingText = node.textContent?.trim();
    }
</script>

<div
    bind:this={ref}
    data-slot="command-group"
    class={['ui-command-group', className]}
    {...rest}
    {...{ 'cmdk-group': '' }}
    role="presentation"
    hidden={render ? undefined : true}
    data-value={String(groupValue)}
>
    {#if heading}
        <div {...{ 'cmdk-group-heading': '' }} aria-hidden="true" id={headingId} {@attach trackHeading}>
            {#if typeof heading === 'string'}{heading}{:else}{@render heading()}{/if}
        </div>
    {/if}
    <div {...{ 'cmdk-group-items': '' }} role="group" aria-labelledby={heading ? headingId : undefined}>
        {@render children?.()}
    </div>
</div>
