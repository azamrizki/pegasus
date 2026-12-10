<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';

    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Message, MessageContent, MessageFooter } from '@/frontend/components/ui/message';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define types
     */
    interface MessageActionProps {
        label: string;
        icon: IconName;
        iconClass?: string;
        pressed?: boolean;
        onclick?: () => void;
    }

    /**
     * define variable
     */
    const reply = `Install Dialog, then open it from the gear button in \`site-header.tsx\`.

\`\`\`bash
npx shadcn@latest add dialog
\`\`\`

Wrap the button in a \`DialogTrigger\` and put the settings form in \`DialogContent\`. Focus moves into the dialog when it opens, and **Esc** closes it.`;

    let copied = $state(false);
    let feedback = $state<'like' | 'dislike' | null>(null);
    let copiedTimeout: ReturnType<typeof setTimeout> | undefined;

    /**
     * copy the reply and show the check icon for two seconds
     */
    function copyReply() {
        void navigator.clipboard.writeText(reply);
        copied = true;
        clearTimeout(copiedTimeout);
        copiedTimeout = setTimeout(() => (copied = false), 2000);
    }
</script>

{#snippet messageAction({ label, icon, iconClass, pressed, onclick }: MessageActionProps)}
    <Tooltip>
        <TooltipTrigger {onclick}>
            {#snippet child({ props })}
                <Button variant="ghost" size="icon-sm" aria-label={label} aria-pressed={pressed} {...props}>
                    <Icon name={icon} class={iconClass} />
                </Button>
            {/snippet}
        </TooltipTrigger>
        <TooltipContent>
            <p>{label}</p>
        </TooltipContent>
    </Tooltip>
{/snippet}

<div class="mx-auto flex w-full max-w-md flex-col gap-8 py-6 text-sm">
    <Message align="end">
        <MessageContent class="gap-2">
            <Bubble align="end" variant="muted">
                <BubbleContent>How do I add a settings dialog? It should open from the gear icon in the header.</BubbleContent>
            </Bubble>
            <MessageFooter>
                {@render messageAction({ label: 'Copy', icon: 'copy' })}
                {@render messageAction({ label: 'Edit', icon: 'pencil' })}
            </MessageFooter>
        </MessageContent>
    </Message>
    <Message>
        <MessageContent class="gap-2">
            <!-- The docs render the reply through a Markdown component (streamdown + CodeBlock); the rendered markup is written out by hand. -->
            <div data-slot="markdown" class="flex w-full min-w-0 flex-col gap-3 overflow-hidden">
                <p>
                    Install Dialog, then open it from the gear button in <code class="rounded-sm bg-muted px-1 py-0.5 font-mono text-[0.9em]">site-header.tsx</code>.
                </p>
                <pre class="overflow-x-auto rounded-lg border bg-muted/50 px-3 py-2.5 font-mono text-xs"><code>npx shadcn@latest add dialog</code></pre>
                <p>
                    Wrap the button in a <code class="rounded-sm bg-muted px-1 py-0.5 font-mono text-[0.9em]">DialogTrigger</code> and put the settings form in <code
                        class="rounded-sm bg-muted px-1 py-0.5 font-mono text-[0.9em]">DialogContent</code
                    >. Focus moves into the dialog when it opens, and <strong>Esc</strong> closes it.
                </p>
            </div>
            <MessageFooter class="px-0">
                {@render messageAction({ label: copied ? 'Copied' : 'Copy', icon: copied ? 'check' : 'copy', onclick: copyReply })}
                {@render messageAction({
                    label: 'Good response',
                    icon: 'thumbs-up',
                    iconClass: feedback === 'like' ? 'fill-current' : undefined,
                    pressed: feedback === 'like',
                    onclick: () => (feedback = feedback === 'like' ? null : 'like'),
                })}
                {@render messageAction({
                    label: 'Bad response',
                    icon: 'thumbs-down',
                    iconClass: feedback === 'dislike' ? 'fill-current' : undefined,
                    pressed: feedback === 'dislike',
                    onclick: () => (feedback = feedback === 'dislike' ? null : 'dislike'),
                })}
                {@render messageAction({ label: 'Retry', icon: 'refresh-ccw' })}
            </MessageFooter>
        </MessageContent>
    </Message>
</div>
