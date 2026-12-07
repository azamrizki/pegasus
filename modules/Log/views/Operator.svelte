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

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import OperatorLogController from '@/frontend/actions/Modules/Log/Http/Controllers/OperatorLogController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { DataTable, DataTableCell, DataTableFilter } from '@/frontend/components/table';
    import { Badge } from '@/frontend/components/ui/badge';
    import { DropdownMenuItem } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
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
    const id = $props.id();
    let selected = $state.raw<Row | null>(null);
    let detailOpen = $state(false);
    const device = $derived([selected?.browser, selected?.os].filter(Boolean).join(' · '));

    const columns: TableColumn<Row>[] = [
        { key: 'created_at', label: 'log.operator.columns.when', class: 'log-operator-muted' },
        { key: 'operator.username', label: 'log.operator.columns.operator', sortable: false, sub: 'operator.fullname', copy: true },
        { key: 'ip', label: 'log.operator.columns.ip', class: 'log-operator-mono', copy: true },
        { key: 'event', label: 'log.operator.columns.event', cell: eventCell },
        { key: 'subject', label: 'log.operator.columns.subject', sortKey: 'subject_type', cell: subjectCell },
        { key: 'browser', label: 'log.operator.drawer.device', sortable: false, sub: 'os', hidden: true },
    ];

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
    <Badge variant="outline" class="log-event-badge" data-event={row.event}>{eventLabel(row.event)}</Badge>
{/snippet}

{#snippet subjectCell({ row }: { row: Row })}
    <DataTableCell value={row.subject?.name} sub={row.subject?.id ? `#${row.subject.id}` : null} />
{/snippet}

<AppHead title={t('log.operator.title')} />

<div class="log-operator-page">
    <DataTable {table} {columns} exportable>
        {#snippet filters(table)}
            <DataTableFilter label="log.operator.columns.event" name="event" for="{id}-event">
                <NativeSelect id="{id}-event" bind:value={table.filters.event}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    {#each events as event (event)}
                        <NativeSelectOption value={event}>{eventLabel(event)}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="log.operator.columns.operator" name="operator_id" for="{id}-operator">
                <NativeSelect id="{id}-operator" bind:value={table.filters.operator_id}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    {#each operators as operator (operator.id)}
                        <NativeSelectOption value={String(operator.id)}>{operator.label}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </DataTableFilter>
            <DataTableFilter label="log.operator.filter.period" name={['date_from', 'date_to']} span={2} for="{id}-date-from">
                <div class="log-operator-period">
                    <Input id="{id}-date-from" type="date" aria-label={t('log.operator.filter.dateFrom')} title={t('log.operator.filter.dateFrom')} max={String(table.filters.date_to ?? '') || undefined} bind:value={table.filters.date_from} />
                    <Input id="{id}-date-to" type="date" aria-label={t('log.operator.filter.dateTo')} title={t('log.operator.filter.dateTo')} min={String(table.filters.date_from ?? '') || undefined} bind:value={table.filters.date_to} />
                </div>
            </DataTableFilter>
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
                            <Badge variant="outline" class="log-event-badge" data-event={selected.event}>{eventLabel(selected.event)}</Badge>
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
