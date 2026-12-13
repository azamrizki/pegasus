<!--
@component
EmptyState — the "nothing here" block of a list, panel or page, on top of shadcn's Empty: an icon in a tinted box, an
optional title, a description and an optional row of actions. Pass already-translated texts.

```svelte
<EmptyState icon="tabler:folder-open" title={t('fileManager.empty.title')} description={t('fileManager.empty.text')} />
<EmptyState icon="tabler:inbox" description={t('horizon.empty.metrics')}>
    {#snippet actions()}
        <Button size="sm" onclick={reload}>{t('common.refresh')}</Button>
    {/snippet}
</EmptyState>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { Snippet } from 'svelte';

    import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyMedia, EmptyTitle } from '@/frontend/components/ui/empty';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    interface Props {
        icon?: IconName;
        title?: string;
        description?: string;
        /** buttons or links below the text */
        actions?: Snippet;
        class?: string;
    }

    /**
     * define props
     */
    let { icon, title, description, actions, class: className }: Props = $props();
</script>

<Empty class={className}>
    <EmptyHeader>
        {#if icon}
            <EmptyMedia variant="icon"><Icon name={icon} /></EmptyMedia>
        {/if}
        {#if title}
            <EmptyTitle>{title}</EmptyTitle>
        {/if}
        {#if description}
            <EmptyDescription>{description}</EmptyDescription>
        {/if}
    </EmptyHeader>
    {#if actions}
        <EmptyContent>
            {@render actions()}
        </EmptyContent>
    {/if}
</Empty>
