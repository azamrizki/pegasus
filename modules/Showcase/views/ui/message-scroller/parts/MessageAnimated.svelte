<script lang="ts">
    /**
     * define import
     */
    import type { Attachment } from 'svelte/attachments';
    import type { ComponentProps } from 'svelte';
    import type { MessageAnimationPreset } from './animations';
    import type { ChatMessage } from './chat.svelte';
    import type { BubbleVariant } from '@/frontend/components/ui/bubble';

    import { untrack } from 'svelte';
    import { Bubble, BubbleContent } from '@/frontend/components/ui/bubble';
    import { Message, MessageContent } from '@/frontend/components/ui/message';
    import { MessageScrollerItem } from '@/frontend/components/ui/message-scroller';

    import { MESSAGE_ANIMATIONS } from './animations';
    import { getParagraphs } from './chat.svelte';

    /**
     * define types
     *
     * The docs' MessageAnimated row: a MessageScrollerItem holding one bubble per message. User rows are
     * anchors by default and play the entrance preset when they mount (motion.create(MessageScrollerItem)
     * in the docs).
     */
    type Props = Omit<ComponentProps<typeof MessageScrollerItem>, 'messageId' | 'children'> & {
        message: ChatMessage;
        animationPreset?: MessageAnimationPreset;
        userVariant?: BubbleVariant;
        assistantVariant?: BubbleVariant;
    };

    /**
     * define props
     */
    let { message, animationPreset = MESSAGE_ANIMATIONS['slide-up'], userVariant = 'muted', assistantVariant = 'ghost', scrollAnchor, ...rest }: Props = $props();

    /**
     * define variable
     */
    const isUserMessage = $derived(message.role === 'user');
    const paragraphs = $derived(getParagraphs(message.text));

    /**
     * play the entrance animation once on mount (untracked: a later preset change doesn't replay it), unless
     * the reader prefers reduced motion
     */
    const enter: Attachment<HTMLElement> = (node) =>
        untrack(() => {
            if (message.role !== 'user' || matchMedia('(prefers-reduced-motion: reduce)').matches) return;

            if (animationPreset.transformOrigin) node.style.transformOrigin = animationPreset.transformOrigin;
            node.animate(animationPreset.keyframes, { ...animationPreset.options, fill: 'backwards' });
        });
</script>

<MessageScrollerItem messageId={message.id} scrollAnchor={scrollAnchor ?? isUserMessage} {...rest} {@attach enter}>
    <Message align={isUserMessage ? 'end' : 'start'}>
        <MessageContent>
            <Bubble variant={isUserMessage ? userVariant : assistantVariant}>
                <BubbleContent class="space-y-2">
                    <!-- paragraphs have no identity of their own (the docs key them by position too) -->
                    {#each paragraphs as paragraph, index (index)}
                        <p class="whitespace-pre-wrap">{paragraph}</p>
                    {/each}
                </BubbleContent>
            </Bubble>
        </MessageContent>
    </Message>
</MessageScrollerItem>
