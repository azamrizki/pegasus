<!--
@component
FieldHint — the description under a form field (FormField renders it). It keeps to one line: a longer text ends in
"…" and shows whole in a tooltip on hover, on focus and on click (tap), so a field with a long hint stays as tall as
its neighbours.

```svelte
<FieldHint text={t('operator.hints.blocked')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { FieldDescription } from '@/frontend/components/form/controls/field';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define types
     */
    interface Props {
        text: string;
    }

    /**
     * define props
     */
    let { text }: Props = $props();

    /**
     * define variable
     */
    let clamped = $state(false);
    let open = $state(false);
    /** whether the tooltip was open when the press began (the trigger closes it on press) */
    let wasOpen = false;

    /**
     * whether the text is cut off, again on every resize
     */
    function measure(node: HTMLElement) {
        const check = () => {
            clamped = node.scrollWidth > node.clientWidth + 1;
        };
        const observer = new ResizeObserver(check);
        observer.observe(node);
        check();
        return () => observer.disconnect();
    }

    /**
     * Enter or Space on the focused hint opens or closes its tooltip, like a click
     */
    function onKeydown(event: KeyboardEvent) {
        if (event.key !== 'Enter' && event.key !== ' ') return;
        event.preventDefault();
        open = !open;
    }
</script>

{#if clamped}
    <Tooltip bind:open>
        <TooltipTrigger>
            {#snippet child({ props })}
                <FieldDescription
                    {...props}
                    class="form-field-hint"
                    data-clamped=""
                    role="button"
                    tabindex={0}
                    onpointerdown={(event: PointerEvent) => {
                        wasOpen = open;
                        (props.onpointerdown as (event: PointerEvent) => void)(event);
                    }}
                    onclick={() => (open = !wasOpen)}
                    onkeydown={onKeydown}
                    {@attach measure}
                >
                    {text}
                </FieldDescription>
            {/snippet}
        </TooltipTrigger>
        <TooltipContent class="form-field-hint-tip">{text}</TooltipContent>
    </Tooltip>
{:else}
    <FieldDescription class="form-field-hint" {@attach measure}>{text}</FieldDescription>
{/if}
