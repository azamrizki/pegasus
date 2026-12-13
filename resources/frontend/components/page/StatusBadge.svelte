<!--
@component
StatusBadge — the one badge for the state or kind of a record: status columns, a setting's state, event names. An
outline Badge tinted by `tone` (success green, warning amber, destructive red, info blue, accent indigo, neutral grey).
A known `status` brings its own tone and label (`active` success, `inactive` neutral, `blocked` warning, `archived`
destructive, labelled `common.<status>`); `tone` and `label` (or children) override them. Use it instead of a plain
Badge with its own colours, so every state looks the same across modules.

```svelte
<StatusBadge status={row.active ? 'active' : 'inactive'} />
<StatusBadge tone="warning" label={t('common.active')} />
<StatusBadge tone={eventTone(row.event)}>{eventLabel(row.event)}</StatusBadge>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { RecordStatus, StatusTone } from '@/frontend/types/components/page';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { Badge } from '@/frontend/components/ui/badge';

    /**
     * define types
     */
    interface Props {
        /** a known record state: sets the tone and the label */
        status?: RecordStatus;
        tone?: StatusTone;
        label?: string;
        class?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { status, tone, label, class: className, children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const STATUS_TONES: Record<RecordStatus, StatusTone> = {
        active: 'success',
        inactive: 'neutral',
        blocked: 'warning',
        archived: 'destructive',
    };
    const resolvedTone = $derived(tone ?? (status ? STATUS_TONES[status] : 'neutral'));
    const text = $derived(label ?? (status ? t(`common.${status}`) : ''));
</script>

<Badge variant="outline" class={['status-badge', className]} data-tone={resolvedTone} data-status={status}>
    {#if children}{@render children()}{:else}{text}{/if}
</Badge>
