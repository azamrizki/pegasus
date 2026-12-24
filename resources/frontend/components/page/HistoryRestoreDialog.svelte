<!--
@component
HistoryRestoreDialog — "Restore this change?" for one `updated` entry of HistoryTimeline: a bordered list of the
entry's restorable fields, each with a checkbox (all ticked when it opens), its label and the present value struck
through → the value it goes back to (the entry's `before`); a warning under a field changed again since the entry, a
note that the restore is itself a change in the history, and Cancel / Restore (disabled while nothing is ticked).
Internal to HistoryTimeline, which runs the request: `onrestore` resolves to an error text, or null when done.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { HistoryEntry } from '@/frontend/types/components/page';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { DataTableCheckbox } from '@/frontend/components/table';
    import { Button } from '@/frontend/components/ui/button';
    import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        open?: boolean;
        entry: HistoryEntry | null;
        /** the record's present values of the restorable fields */
        current: Record<string, unknown>;
        /** the record's name, first in the description */
        label?: string;
        labelOf: (field: string) => string;
        valueOf: (field: string, value: unknown) => string;
        /** whether two raw values are the same */
        same: (a: unknown, b: unknown) => boolean;
        onrestore: (fields: string[]) => Promise<string | null>;
    }

    /**
     * define props
     */
    let { open = $bindable(false), entry, current, label, labelOf, valueOf, same, onrestore }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let selected = $state<string[]>([]);
    let busy = $state(false);
    let error = $state<string | null>(null);
    let openedFor = $state<number | null>(null);

    const changes = $derived(entry?.changes.filter((change) => change.restorable) ?? []);
    const description = $derived(
        entry
            ? [label, t('history.restore.dialogDescription', { actor: entry.actor?.name ?? t('history.system'), date: entry.created_at ?? '—' })]
                  .filter(Boolean)
                  .join(' · ')
            : '',
    );

    /**
     * tick every field again each time the dialog opens for an entry
     */
    $effect.pre(() => {
        const id = open ? (entry?.id ?? null) : null;
        if (id === openedFor) return;
        openedFor = id;
        if (id === null) return;
        selected = changes.map((change) => change.field);
        error = null;
    });

    /**
     * tick or untick one field
     */
    function toggle(field: string, checked: boolean) {
        selected = checked ? [...selected, field] : selected.filter((item) => item !== field);
    }

    /**
     * restore the ticked fields; close when done, else show why under the list
     */
    async function submit() {
        if (!selected.length || busy) return;
        busy = true;
        error = await onrestore(changes.map((change) => change.field).filter((field) => selected.includes(field)));
        busy = false;
        if (error === null) open = false;
    }
</script>

<Dialog bind:open>
    <DialogContent class="history-restore-dialog">
        <DialogHeader>
            <DialogTitle>{t('history.restore.dialogTitle')}</DialogTitle>
            <DialogDescription>{description}</DialogDescription>
        </DialogHeader>
        <ul class="history-restore-list">
            {#each changes as change (change.field)}
                {@const checked = selected.includes(change.field)}
                {@const moved = !same(current[change.field], change.after)}
                <li>
                    <label class="history-restore-item">
                    <DataTableCheckbox {checked} label={t('history.restore.selectField', { field: labelOf(change.field) })} onchange={(next) => toggle(change.field, next)} />
                    <span class="history-restore-label">{labelOf(change.field)}</span>
                    <span class="history-restore-value">
                        <span class="history-old">{valueOf(change.field, current[change.field])}</span>
                        <span class="history-arrow" aria-hidden="true">→</span>
                        <span class="history-restore-target">{valueOf(change.field, change.before)}</span>
                    </span>
                    {#if moved}
                        <span class="history-restore-warning">
                            <Icon name="tabler:alert-triangle" />
                            {t('history.restore.changedSince')}
                        </span>
                    {/if}
                    </label>
                </li>
            {/each}
        </ul>
        {#if error}
            <p class="history-restore-error" role="alert">{error}</p>
        {/if}
        <p class="history-restore-note">
            <Icon name="tabler:info-circle" />
            {t('history.restore.note')}
        </p>
        <DialogFooter>
            <Button variant="outline" onclick={() => (open = false)}>{t('common.cancel')}</Button>
            <Button disabled={!selected.length || busy} onclick={submit}>
                {#if busy}<Spinner />{:else}<Icon name="tabler:arrow-back-up" />{/if}
                {t('history.restore.action')}
            </Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
