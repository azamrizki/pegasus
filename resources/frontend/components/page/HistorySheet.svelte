<!--
@component
HistorySheet — a sheet from the right holding the HistoryTimeline of one record, opened from a table row's "History"
menu item. The timeline mounts when the sheet opens (and again for another record), so nothing loads while closed.
`onrestored` runs after values were restored from the history (reload the table there).

```svelte
<HistorySheet bind:open={historyOpen} subject="operator" id={historyRow.id} label={historyRow.username} {fields} onrestored={() => table.reload()} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { Icon } from '@/frontend/components/ui/icon';
    import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';
    import HistoryTimeline from './HistoryTimeline.svelte';

    /**
     * define types
     */
    interface Props {
        open?: boolean;
        /** the record type: an alias of config/history.php */
        subject: string;
        id: number | string | null;
        /** the record's name in the title */
        label: string;
        /** attribute key → translated label */
        fields?: Record<string, string>;
        format?: (field: string, value: unknown) => string | undefined;
        /** called after values were restored from the history */
        onrestored?: () => void;
    }

    /**
     * define props
     */
    let { open = $bindable(false), subject, id, label, fields = {}, format, onrestored }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
</script>

<Sheet bind:open>
    <SheetContent side="right" class="history-sheet">
        <SheetHeader class="history-sheet-header">
            <SheetTitle class="history-sheet-title">
                <Icon name="tabler:history" />
                {t('history.title', { name: label })}
            </SheetTitle>
            <SheetDescription>{t('history.description')}</SheetDescription>
        </SheetHeader>
        <div class="history-sheet-body">
            {#if id !== null}
                {#key `${subject}:${id}`}
                    <HistoryTimeline {subject} {id} {label} {fields} {format} {onrestored} />
                {/key}
            {/if}
        </div>
    </SheetContent>
</Sheet>
