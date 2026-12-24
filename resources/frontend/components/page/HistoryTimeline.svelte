<!--
@component
HistoryTimeline — the change history of one record, newest first, read from the Log module's `log-history.show`
endpoint: one entry per audit row (event icon on the line, author, event badge, raw timestamp), the changed fields in a
bordered box (label | old → new; a creation lists its values) and, for readers of the operator log, the IP and browser.
"Load older changes" pages back 20 at a time. `subject` is an alias of `config/history.php`; `fields` maps attribute
keys to translated labels (others are humanised); `format` may render a value itself (return undefined to fall back).

When the server says the viewer may restore (`can_restore`: the subject has a restorer and the viewer holds
`<alias>.update`), each restorable `updated` entry gets a restore button at the end of its head (a dialog with the
entry's restorable fields, all ticked) and each restorable change row a small button (shown on hover or focus, always
on touch screens and phones) that restores that field alone after a confirmation. A restore is saved as a new
`updated` entry; the timeline reloads from the top and calls `onrestored`, so the page can refresh its table or form.

```svelte
<HistoryTimeline subject="operator" id={operator.id} label={operator.username} fields={{ email: t('operator.columns.email') }} ontotal={(n) => (count = n)} onrestored={() => table.reload()} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { HistoryEntry, HistoryPage, StatusTone } from '@/frontend/types/components/page';

    import type { HistoryChange } from '@/frontend/types/components/page';

    import { onMount } from 'svelte';
    import { useConfirm } from '@/frontend/composables/useConfirm';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';
    import { xsrfHeaders } from '@/frontend/utils/echo';

    import RecordHistoryController from '@/frontend/wayfinder/actions/Modules/Log/Http/Controllers/RecordHistoryController';
    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Skeleton } from '@/frontend/components/ui/skeleton';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';
    import EmptyState from './EmptyState.svelte';
    import HistoryRestoreDialog from './HistoryRestoreDialog.svelte';
    import StatusBadge from './StatusBadge.svelte';

    /**
     * define types
     */
    interface Props {
        /** the record type: an alias of config/history.php (`operator`, `role`, `module`, `module-group`) */
        subject: string;
        id: number | string;
        /** the record's name, in the restore dialog */
        label?: string;
        /** attribute key → translated label */
        fields?: Record<string, string>;
        /** render a value yourself; undefined falls back to the generic formatting */
        format?: (field: string, value: unknown) => string | undefined;
        /** called with the number of entries once the first page arrived */
        ontotal?: (total: number) => void;
        /** called after values were restored from the history */
        onrestored?: () => void;
        class?: string;
    }

    /**
     * define props
     */
    let { subject, id, label, fields = {}, format, ontotal, onrestored, class: className }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const confirm = useConfirm();
    const toast = useToast();

    /**
     * define variable
     */
    let items = $state.raw<HistoryEntry[]>([]);
    let nextBefore = $state<number | null>(null);
    let loading = $state(true);
    let loadingMore = $state(false);
    let failed = $state(false);
    let canRestore = $state(false);
    let current = $state.raw<Record<string, unknown>>({});
    let restoreOpen = $state(false);
    let restoreEntry = $state.raw<HistoryEntry | null>(null);

    const EVENT_ICONS: Record<string, IconName> = {
        created: 'plus',
        registered: 'plus',
        updated: 'pencil',
        deleted: 'trash-2',
        archived: 'trash-2',
        force_deleted: 'trash-2',
        restored: 'rotate-ccw',
    };
    const EVENT_TONES: Record<string, StatusTone> = {
        created: 'success',
        registered: 'success',
        updated: 'info',
        deleted: 'destructive',
        archived: 'destructive',
        force_deleted: 'destructive',
        restored: 'warning',
    };

    /**
     * fetch one page (the newest when `before` is null) and append it
     */
    async function load(before: number | null) {
        failed = false;
        try {
            const url = RecordHistoryController.show.url({ subject, id }, before ? { query: { before } } : undefined);
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(String(response.status));
            const data = (await response.json()) as HistoryPage;
            items = before ? [...items, ...data.items] : data.items;
            nextBefore = data.next_before;
            canRestore = data.can_restore;
            current = data.current ?? {};
            if (data.total !== null) ontotal?.(data.total);
        } catch {
            failed = true;
        }
    }

    /**
     * the first page, again after a failure
     */
    async function loadFirst() {
        loading = true;
        await load(null);
        loading = false;
    }

    /**
     * the next older page
     */
    async function loadMore() {
        if (nextBefore === null || loadingMore) return;
        loadingMore = true;
        await load(nextBefore);
        loadingMore = false;
    }

    /**
     * the label of an attribute: the caller's translation, else the key in words (`blocked_reason` → Blocked reason)
     */
    function labelOf(field: string): string {
        if (fields[field]) return fields[field];
        const words = field.replace(/[_-]+/g, ' ').trim();
        return words.charAt(0).toUpperCase() + words.slice(1);
    }

    /**
     * one value as text: — for nothing, Yes/No (Active/Inactive for `active`), lists comma-joined, objects as JSON
     */
    function valueOf(field: string, value: unknown): string {
        const custom = format?.(field, value);
        if (custom !== undefined) return custom;
        if (value === null || value === undefined || value === '') return '—';
        if (typeof value === 'boolean') {
            if (field === 'active') return t(value ? 'common.active' : 'common.inactive');
            return t(value ? 'history.yes' : 'history.no');
        }
        if (Array.isArray(value)) return value.length ? value.map((item) => (typeof item === 'object' && item !== null ? JSON.stringify(item) : String(item))).join(', ') : '—';
        if (typeof value === 'object') return JSON.stringify(value);
        return String(value);
    }

    /**
     * whether two raw values are the same once formatting differences are gone (true / 1, null / '', 15 / '15.00')
     */
    function same(a: unknown, b: unknown): boolean {
        const plain = (value: unknown): string | null => {
            if (value === null || value === undefined || value === '') return null;
            if (typeof value === 'boolean') return value ? '1' : '0';
            if (typeof value === 'object') return JSON.stringify(value);
            if (typeof value === 'string' && /^-?\d+(\.\d+)?$/.test(value)) return String(Number(value));
            return String(value);
        };
        return plain(a) === plain(b);
    }

    /**
     * put fields of an entry back; resolves to the reason it failed, or null once saved (then a toast, the timeline
     * from the top and `onrestored`)
     */
    async function restore(entry: HistoryEntry, restoreFields: string[]): Promise<string | null> {
        try {
            const response = await fetch(RecordHistoryController.restore.url({ subject, id }), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...xsrfHeaders() },
                body: JSON.stringify({ entry: entry.id, fields: restoreFields }),
            });
            if (response.status === 422) {
                const data = (await response.json()) as { message?: string; errors?: Record<string, string[]> };
                return Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? t('history.restore.failed');
            }
            if (response.status === 403) return t('history.restore.forbidden');
            if (!response.ok) return t('history.restore.failed');
        } catch {
            return t('history.restore.failed');
        }
        toast.success(t('history.restore.done'));
        await load(null);
        onrestored?.();
        return null;
    }

    /**
     * open the restore dialog for an entry
     */
    function openRestore(entry: HistoryEntry) {
        restoreEntry = entry;
        restoreOpen = true;
    }

    /**
     * restore one field after a confirmation
     */
    async function restoreField(entry: HistoryEntry, change: HistoryChange) {
        const field = labelOf(change.field);
        const ok = await confirm({
            title: t('history.restore.fieldTitle', { field }),
            description: t('history.restore.fieldDescription', { field, from: valueOf(change.field, current[change.field]), to: valueOf(change.field, change.before) }),
            confirmText: t('history.restore.action'),
        });
        if (!ok) return;
        const error = await restore(entry, [change.field]);
        if (error) toast.error(error);
    }

    /**
     * the event in words: its own label, the operator log's label, or a neutral "Activity"
     */
    function eventLabel(event: string): string {
        const name = event.replace(/_([a-z])/g, (_, letter: string) => letter.toUpperCase());
        for (const key of [`history.event.${name}`, `log.operator.event.${name}`]) {
            const label = t(key);
            if (label !== key) return label;
        }
        return t('history.event.other');
    }

    /**
     * the meta line under an entry: IP and browser, when the server sent them
     */
    function metaOf(entry: HistoryEntry): string {
        return [
            entry.restored_from ? t('history.restore.restoredFrom', { date: entry.restored_from.created_at ?? '—' }) : null,
            entry.ip ? t('history.ip', { ip: entry.ip }) : null,
            entry.agent,
        ]
            .filter(Boolean)
            .join(' · ');
    }

    onMount(() => {
        void loadFirst();
    });
</script>

<div class={['history-timeline', className]}>
    {#if loading}
        <div class="history-skeleton" aria-busy="true" aria-label={t('common.loading')}>
            {#each [1, 2, 3] as row (row)}
                <div class="history-skeleton-row">
                    <Skeleton class="history-skeleton-dot" />
                    <div class="history-skeleton-lines">
                        <Skeleton class="history-skeleton-line" />
                        <Skeleton class="history-skeleton-box" />
                    </div>
                </div>
            {/each}
        </div>
    {:else if failed && items.length === 0}
        <EmptyState icon="tabler:history-off" description={t('history.error')}>
            {#snippet actions()}
                <Button size="sm" variant="outline" onclick={loadFirst}>{t('history.retry')}</Button>
            {/snippet}
        </EmptyState>
    {:else if items.length === 0}
        <EmptyState icon="tabler:history" title={t('history.emptyTitle')} description={t('history.emptyText')} />
    {:else}
        <ol class="history-list">
            {#each items as entry (entry.id)}
                {@const meta = metaOf(entry)}
                <li class="history-entry">
                    <span class="history-dot"><Icon name={EVENT_ICONS[entry.event] ?? 'tabler:point'} /></span>
                    <div class="history-body">
                        <div class="history-head">
                            <span class="history-avatar">
                                {#if entry.actor}{entry.actor.initials}{:else}<Icon name="tabler:settings" />{/if}
                            </span>
                            <span class="history-actor">{entry.actor?.name ?? t('history.system')}</span>
                            <StatusBadge tone={EVENT_TONES[entry.event] ?? 'neutral'} label={eventLabel(entry.event)} />
                            <span class="history-time">{entry.created_at ?? '—'}</span>
                            {#if canRestore && entry.restorable}
                                <Tooltip>
                                    <TooltipTrigger>
                                        {#snippet child({ props })}
                                            <Button {...props} variant="ghost" size="icon-sm" class="history-restore" aria-label={t('history.restore.action')} onclick={() => openRestore(entry)}>
                                                <Icon name="tabler:arrow-back-up" />
                                            </Button>
                                        {/snippet}
                                    </TooltipTrigger>
                                    <TooltipContent>{t('history.restore.action')}</TooltipContent>
                                </Tooltip>
                            {/if}
                        </div>
                        {#if entry.changes.length}
                            <dl class="history-changes">
                                {#each entry.changes as change (change.field)}
                                    {@const restorable = canRestore && change.restorable}
                                    {@const tip = t('history.restore.fieldTip', { field: labelOf(change.field), value: valueOf(change.field, change.before) })}
                                    <div class="history-change">
                                        <dt class="history-change-label">{labelOf(change.field)}</dt>
                                        <dd class="history-change-value">
                                            <span class="history-change-text">
                                                {#if entry.event === 'updated'}
                                                    <span class="history-old">{valueOf(change.field, change.before)}</span>
                                                    <span class="history-arrow" aria-hidden="true">→</span>
                                                {/if}
                                                <span class="history-new">{valueOf(change.field, change.after)}</span>
                                            </span>
                                            {#if restorable}
                                                <Tooltip>
                                                    <TooltipTrigger>
                                                        {#snippet child({ props })}
                                                            <Button {...props} variant="ghost" size="icon-xs" class="history-change-restore" aria-label={tip} onclick={() => restoreField(entry, change)}>
                                                                <Icon name="tabler:arrow-back-up" />
                                                            </Button>
                                                        {/snippet}
                                                    </TooltipTrigger>
                                                    <TooltipContent>{tip}</TooltipContent>
                                                </Tooltip>
                                            {/if}
                                        </dd>
                                    </div>
                                {/each}
                            </dl>
                        {/if}
                        {#if meta}
                            <p class="history-meta">{meta}</p>
                        {/if}
                    </div>
                </li>
            {/each}
        </ol>
        {#if failed}
            <p class="history-error">{t('history.error')}</p>
        {/if}
        {#if nextBefore !== null}
            <Button variant="ghost" size="sm" class="history-more" disabled={loadingMore} onclick={loadMore}>
                {#if loadingMore}<Spinner />{/if}
                {t('history.loadMore')}
            </Button>
        {/if}
    {/if}
</div>

{#if canRestore}
    <HistoryRestoreDialog bind:open={restoreOpen} entry={restoreEntry} {current} {label} {labelOf} {valueOf} {same} onrestore={(restoreFields) => (restoreEntry ? restore(restoreEntry, restoreFields) : Promise.resolve(null))} />
{/if}
