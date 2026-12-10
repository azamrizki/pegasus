<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';

    import {
        Attachment,
        AttachmentAction,
        AttachmentActions,
        AttachmentContent,
        AttachmentDescription,
        AttachmentGroup,
        AttachmentMedia,
        AttachmentTitle,
    } from '@/frontend/components/ui/attachment';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Item {
        name: string;
        meta: string;
        icon?: IconName;
        src?: string;
    }

    /**
     * define variable
     */
    const items: Item[] = [
        { name: 'briefing-notes.pdf', meta: 'PDF · 1.4 MB', icon: 'file-text' },
        {
            name: 'workspace.png',
            meta: 'PNG · 820 KB',
            src: 'https://images.unsplash.com/photo-1497366754035-f200968a6e72?w=900&auto=format&fit=crop&q=80',
        },
        { name: 'customers.csv', meta: 'CSV · 18 KB', icon: 'table' },
        { name: 'renderer.tsx', meta: 'TSX · 12 KB', icon: 'file-code' },
    ];
</script>

<div class="mx-auto w-full max-w-sm py-12">
    <AttachmentGroup class="w-full">
        {#each items as item (item.name)}
            <Attachment class="w-64">
                {#if item.src}
                    <AttachmentMedia variant="image">
                        <img src={item.src} alt={item.name} />
                    </AttachmentMedia>
                {:else if item.icon}
                    <AttachmentMedia>
                        <Icon name={item.icon} />
                    </AttachmentMedia>
                {/if}
                <AttachmentContent>
                    <AttachmentTitle>{item.name}</AttachmentTitle>
                    <AttachmentDescription>{item.meta}</AttachmentDescription>
                </AttachmentContent>
                <AttachmentActions>
                    <AttachmentAction aria-label={`Remove ${item.name}`}>
                        <Icon name="x" />
                    </AttachmentAction>
                </AttachmentActions>
            </Attachment>
        {/each}
    </AttachmentGroup>
</div>
