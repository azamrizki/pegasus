<!--
@component
ChatComposer — the read-only composer of the scripted chat examples: the queued message in a field-like frame, the
"add" menu, any extra controls of the example (form kit elements bound to `values`) and the send button.

```svelte
<ChatComposer text={nextText} empty="No messages queued." status={session.status} disabled={isBusy} onsend={send} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { ButtonElement, FieldScope } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuSeparator, DropdownMenuTrigger } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        /** the next scripted message; nothing queued when empty */
        text?: string;
        /** shown when nothing is queued */
        empty: string;
        /** the chat status: the text dims while a reply is on its way */
        status: string;
        /** block the send button */
        disabled?: boolean;
        onsend: () => void;
        /** the object the elements in `tools` read and write */
        values?: Record<string, unknown>;
        /** extra elements between the menu and the send button */
        tools?: Snippet;
    }

    /**
     * define props
     */
    let { text, empty, status, disabled = false, onsend, values = {}, tools }: Props = $props();
</script>

<div class="showcase-ui-composer">
    <p class="showcase-ui-composer-text" data-status={status}>
        {#if text}
            {text}
        {:else}
            <span class="text-muted-foreground">{empty}</span>
        {/if}
    </p>
    <FieldScope value={values} layout="inline" class="showcase-ui-composer-actions">
        <DropdownMenu>
            <DropdownMenuTrigger>
                {#snippet child({ props })}
                    <Button aria-label="Add files" type="button" size="icon-sm" variant="outline" {...props}>
                        <Icon name="plus" />
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" side="top" class="w-44">
                <DropdownMenuItem>
                    <Icon name="paperclip" />
                    Add Photos & Files
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem>
                    <Icon name="image" />
                    Create Image
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="telescope" />
                    Deep Research
                </DropdownMenuItem>
                <DropdownMenuItem>
                    <Icon name="globe" />
                    Web Search
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
        {@render tools?.()}
        <ButtonElement icon="arrow-up" size="icon-sm" ariaLabel="Send" disabled={disabled || !text} onclick={onsend} class="ml-auto" />
    </FieldScope>
</div>
