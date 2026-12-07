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
    import type { TableColumn } from '@/frontend/composables/useTable.svelte';

    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { NativeSelect, NativeSelectOption } from '@/frontend/components/ui/native-select';
    import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/frontend/components/ui/sheet';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useTable } from '@/frontend/composables/useTable.svelte';

    import OperatorLogController from '@/frontend/actions/Modules/Log/Http/Controllers/OperatorLogController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import DataTable from '@/frontend/components/table/DataTable.svelte';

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
    const { t } = useI18n();
    const table = useTable<Row>({
        url: OperatorLogController.index.url(),
        tableUrl: OperatorLogController.table.url(),
        exportUrl: OperatorLogController.export.url(),
        sortColumn: 'created_at',
        sortDir: 'desc',
        filters: { event: '', operator_id: '', date_from: '', date_to: '' },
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
        { key: 'operator', label: 'log.operator.columns.operator', sortable: false, cell: operatorCell },
        { key: 'ip', label: 'log.operator.columns.ip', class: 'log-operator-mono' },
        { key: 'event', label: 'log.operator.columns.event', cell: eventCell },
        { key: 'subject', label: 'log.operator.columns.subject', sortKey: 'subject_type', cell: subjectCell },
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
     * open the detail drawer of a row
     */
    function openDetail(row: Row) {
        selected = row;
        detailOpen = true;
    }
</script>

{#snippet operatorCell({ row }: { row: Row })}
    {#if row.operator}
        <span class="log-operator-name">{row.operator.fullname || row.operator.username}</span>
    {:else}
        <span class="data-table-blank">—</span>
    {/if}
{/snippet}

{#snippet eventCell({ row }: { row: Row })}
    <Badge variant="outline" class="log-event-badge" data-event={row.event}>{eventLabel(row.event)}</Badge>
{/snippet}

{#snippet subjectCell({ row }: { row: Row })}
    {#if row.subject}
        <span class="log-operator-name">{row.subject.name}</span>
        {#if row.subject.id}
            <span class="log-operator-muted">#{row.subject.id}</span>
        {/if}
    {:else}
        <span class="data-table-blank">—</span>
    {/if}
{/snippet}

<AppHead title={t('log.operator.title')} />

<div class="log-operator-page">
    <DataTable {table} {columns} exportable>
        {#snippet filters(table)}
            <Field>
                <FieldLabel for="{id}-event">{t('log.operator.columns.event')}</FieldLabel>
                <NativeSelect id="{id}-event" bind:value={table.filters.event}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    {#each events as event (event)}
                        <NativeSelectOption value={event}>{eventLabel(event)}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </Field>
            <Field>
                <FieldLabel for="{id}-operator">{t('log.operator.columns.operator')}</FieldLabel>
                <NativeSelect id="{id}-operator" bind:value={table.filters.operator_id}>
                    <NativeSelectOption value="">{t('common.placeholderAll')}</NativeSelectOption>
                    {#each operators as operator (operator.id)}
                        <NativeSelectOption value={String(operator.id)}>{operator.label}</NativeSelectOption>
                    {/each}
                </NativeSelect>
            </Field>
            <Field>
                <FieldLabel for="{id}-date-from">{t('log.operator.filter.dateFrom')}</FieldLabel>
                <Input id="{id}-date-from" type="date" bind:value={table.filters.date_from} />
            </Field>
            <Field>
                <FieldLabel for="{id}-date-to">{t('log.operator.filter.dateTo')}</FieldLabel>
                <Input id="{id}-date-to" type="date" min={String(table.filters.date_from ?? '') || undefined} bind:value={table.filters.date_to} />
            </Field>
        {/snippet}
        {#snippet actions({ row })}
            <Button size="icon-sm" variant="ghost" aria-label={t('common.view')} title={t('common.view')} onclick={() => openDetail(row)}>
                <Icon name="tabler:eye" />
            </Button>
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
