<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { FilterValue, TableColumn } from '@/frontend/composables/useTable.svelte';
    import type { StatusTone } from '@/frontend/components/page';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import OperatorLogController from '@/frontend/wayfinder/actions/Modules/Log/Http/Controllers/OperatorLogController';
    import { PageTitle, StatusBadge } from '@/frontend/components/page';
    import { DateRangeElement, SelectElement } from '@/frontend/components/form';
    import { DataTable, DataTableCell } from '@/frontend/components/table';
    import { DropdownMenuItem } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';

    /**
     * define types
     */
    interface Change {
        field: string;
        before: string | null;
        after: string | null;
        changed: boolean;
    }

    interface Row {
        id: number;
        created_at: string | null;
        event: string;
        ip: string | null;
        user_agent: string | null;
        browser: string | null;
        os: string | null;
        operator: { id: number; username: string; fullname: string | null } | null;
        subject: { type: string; name: string; id: number | null } | null;
        changes: Change[];
        context: string | null;
    }

    interface OperatorOption {
        id: number;
        label: string;
    }

    interface Props {
        events: string[];
        operators: OperatorOption[];
    }

    /**
     * define props
     */
    let { events, operators }: Props = $props();

    /**
     * define initialization
     */
    const { t, locale } = useI18n();
    const table = useTable<Row>({
        url: OperatorLogController.index.url(),
        tableUrl: OperatorLogController.table.url(),
        exportUrl: OperatorLogController.export.url(),
        sortColumn: 'created_at',
        sortDir: 'desc',
        filters: { event: '', operator_id: '', date_from: '', date_to: '' },
        filterLabels: {
            event: { label: 'log.operator.columns.event', format: (value) => eventLabel(String(value)) },
            operator_id: { label: 'log.operator.columns.operator', format: operatorLabel },
            date_from: { label: 'log.operator.filter.dateFrom', format: dateLabel },
            date_to: { label: 'log.operator.filter.dateTo', format: dateLabel },
        },
    });

    /**
     * define variable
     */
    let selected = $state.raw<Row | null>(null);
    let detailOpen = $state(false);
    const device = $derived([selected?.browser, selected?.os].filter(Boolean).join(' · '));

    const columns: TableColumn<Row>[] = [
        { key: 'created_at', label: 'log.operator.columns.when', muted: true },
        { key: 'operator.username', label: 'log.operator.columns.operator', sortable: false, sub: 'operator.fullname', copy: true },
        { key: 'ip', label: 'log.operator.columns.ip', class: 'log-operator-mono', copy: true },
        { key: 'event', label: 'log.operator.columns.event', cell: eventCell, card: 'head' },
        { key: 'subject', label: 'log.operator.columns.subject', sortKey: 'subject_type', cell: subjectCell },
        { key: 'browser', label: 'log.operator.drawer.device', sortable: false, sub: 'os', hidden: true },
    ];

    /**
     * the badge tone of an event: sign-ins green, failures amber, creations blue, changes indigo, deletions red
     */
    function eventTone(event: string): StatusTone {
        if (event === 'login') return 'success';
        if (event === 'login_failed') return 'warning';
        if (event === 'created' || event === 'restored') return 'info';
        if (event === 'updated' || event === 'reordered') return 'accent';
        if (event === 'deleted' || event === 'force_deleted') return 'destructive';
        return 'neutral';
    }

    /**
     * the translated name of an event, or the raw name when the catalog has none
     */
    function eventLabel(event: string): string {
        const key = `log.operator.event.${event.replace(/_(\w)/g, (_, letter: string) => letter.toUpperCase())}`;
        const label = t(key);
        return label === key ? event : label;
    }

    /**
     * the name of the operator picked in the operator filter, for its chip
     */
    function operatorLabel(value: FilterValue): string {
        return operators.find((operator) => String(operator.id) === String(value))?.label ?? String(value);
    }

    /**
     * a filter date (YYYY-MM-DD) written out in the active locale, for its chip
     */
    function dateLabel(value: FilterValue): string {
        const [year, month, day] = String(value).split('-').map(Number);
        if (!year || !month || !day) return String(value);
        return new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(new Date(year, month - 1, day));
    }

    /**
     * open the detail drawer of a row
     */
    function openDetail(row: Row) {
        selected = row;
        detailOpen = true;
    }
</script>

{#snippet eventCell({ row }: { row: Row })}
    <StatusBadge tone={eventTone(row.event)} label={eventLabel(row.event)} />
{/snippet}

{#snippet subjectCell({ row }: { row: Row })}
    <DataTableCell value={row.subject?.name} sub={row.subject?.id ? `#${row.subject.id}` : null} />
{/snippet}

<PageTitle title={t('log.operator.title')} />

<div class="log-operator-page">
    <DataTable {table} {columns} exportable>
        {#snippet filters()}
            <SelectElement name="event" label={t('log.operator.columns.event')} emptyLabel={t('common.placeholderAll')} options={events.map((event) => ({ value: event, label: eventLabel(event) }))} />
            <SelectElement name="operator_id" label={t('log.operator.columns.operator')} emptyLabel={t('common.placeholderAll')} options={operators.map((operator) => ({ value: String(operator.id), label: operator.label }))} />
            <DateRangeElement name="date_from" endName="date_to" label={t('log.operator.filter.period')} />
        {/snippet}
        {#snippet menu({ row })}
            <DropdownMenuItem onSelect={() => openDetail(row)}>
                <Icon name="tabler:eye" />
                {t('common.view')}
            </DropdownMenuItem>
        {/snippet}
    </DataTable>
</div>

<Sheet bind:open={detailOpen}>
    <SheetContent class="log-detail-sheet">
        {#if selected}
            <SheetHeader>
                <SheetTitle>{t('log.operator.detailTitle', { id: selected.id })}</SheetTitle>
                <SheetDescription>{selected.created_at ?? '—'}</SheetDescription>
            </SheetHeader>

            <div class="log-detail">
                <dl class="log-detail-meta">
                    <div>
                        <dt>{t('log.operator.columns.event')}</dt>
                        <dd>
                            <StatusBadge tone={eventTone(selected.event)} label={eventLabel(selected.event)} />
                        </dd>
                    </div>
                    <div>
                        <dt>{t('log.operator.columns.operator')}</dt>
                        <dd>
                            {#if selected.operator}
                                <span class="log-operator-name">{selected.operator.fullname || selected.operator.username}</span>
                                <span class="log-operator-muted">({selected.operator.username})</span>
                            {:else}
                                —
                            {/if}
                        </dd>
                    </div>
                    <div>
                        <dt>{t('log.operator.columns.ip')}</dt>
                        <dd class="log-operator-mono">{selected.ip ?? '—'}</dd>
                    </div>
                    <div>
                        <dt>{t('log.operator.columns.subject')}</dt>
                        <dd>
                            {#if selected.subject}
                                <span class="log-operator-name">{selected.subject.name}</span>
                                {#if selected.subject.id}
                                    <span class="log-operator-muted">#{selected.subject.id}</span>
                                {/if}
                            {:else}
                                —
                            {/if}
                        </dd>
                    </div>
                    <div class="log-detail-wide">
                        <dt>{t('log.operator.drawer.device')}</dt>
                        <dd>{device || '—'}</dd>
                    </div>
                    <div class="log-detail-wide">
                        <dt>{t('log.operator.drawer.userAgent')}</dt>
                        <dd class="log-detail-agent">{selected.user_agent ?? '—'}</dd>
                    </div>
                </dl>

                <section class="log-detail-section">
                    <h3 class="log-detail-label">{t('log.operator.drawer.changes')}</h3>
                    {#if selected.changes.length}
                        <Table class="log-changes">
                            <TableHeader>
                                <TableRow>
                                    <TableHead>{t('log.operator.drawer.field')}</TableHead>
                                    <TableHead>{t('log.operator.drawer.before')}</TableHead>
                                    <TableHead>{t('log.operator.drawer.after')}</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {#each selected.changes as change (change.field)}
                                    <TableRow data-changed={change.changed ? '' : undefined}>
                                        <TableCell class="log-changes-field">{change.field}</TableCell>
                                        <TableCell class="log-changes-before">{change.before ?? '—'}</TableCell>
                                        <TableCell class="log-changes-after">{change.after ?? '—'}</TableCell>
                                    </TableRow>
                                {/each}
                            </TableBody>
                        </Table>
                    {:else}
                        <p class="log-detail-empty">{t('log.operator.drawer.noChanges')}</p>
                    {/if}
                </section>

                {#if selected.context}
                    <section class="log-detail-section">
                        <h3 class="log-detail-label">{t('log.operator.drawer.context')}</h3>
                        <pre class="log-json">{selected.context}</pre>
                    </section>
                {/if}
            </div>
        {/if}
    </SheetContent>
</Sheet>
