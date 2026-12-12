<script lang="ts">
    /**
     * define import
     */
    import type { HTMLAttributes } from 'svelte/elements';

    import { Icon } from '@/frontend/components/ui/icon';
    import { getResizableGroupContext } from '@/frontend/lib/ui/resizable/context';

    /**
     * define types
     *
     * react-resizable-panels' Separator with shadcn's optional grip. Its aria-orientation is the opposite of
     * the group's, which is what the shadcn classes target.
     */
    interface Props extends Omit<HTMLAttributes<HTMLDivElement>, 'style' | 'children'> {
        withHandle?: boolean;
        style?: string;
        ref?: HTMLDivElement | null;
    }

    /**
     * define props
     */
    let { withHandle = false, id: idProp, style, ref = $bindable(null), class: className, onkeydown, ...rest }: Props = $props();

    /**
     * define injection
     */
    const group = getResizableGroupContext();

    /**
     * define variable
     */
    const generatedId = $props.id();
    const id = $derived(idProp ?? generatedId);
    const aria = $derived(group.separatorAria(id));
    const orientation = $derived(group.orientation === 'horizontal' ? 'vertical' : 'horizontal');

    /**
     * join the group as an explicit hit region
     */
    function register(element: HTMLDivElement) {
        return group.registerSeparator({ id, element });
    }

    /**
     * the library's separator keyboard, after the consumer's handler
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        group.handleSeparatorKeydown(id, event);
    }
</script>

<!-- svelte-ignore a11y_no_noninteractive_tabindex (a focusable separator with aria-valuenow is a widget) -->
<div
    bind:this={ref}
    data-slot="resizable-handle"
    class={['ui-resizable-handle', className]}
    {...rest}
    aria-controls={aria.valueControls}
    aria-orientation={orientation}
    aria-valuemax={aria.valueMax}
    aria-valuemin={aria.valueMin}
    aria-valuenow={aria.valueNow}
    data-separator={group.separatorState(id)}
    data-testid={id}
    {id}
    role="separator"
    style="flex-basis: auto; {style ?? ''}; flex-grow: 0; flex-shrink: 0;"
    tabindex="0"
    onkeydown={handleKeydown}
    {@attach register}
>
    {#if withHandle}
        <div class="ui-resizable-handle-grip">
            <Icon name="grip-vertical" class="size-2.5" />
        </div>
    {/if}
</div>
