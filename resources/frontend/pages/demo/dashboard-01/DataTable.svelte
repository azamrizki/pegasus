<script lang="ts">
    /**
     * define import
     */
    import type { CellContext, ColumnDef, HeaderContext, Renderable } from '@/frontend/composables/useDataTable.svelte';
    import type { Item } from './data';

    import { untrack } from 'svelte';
    import { useDataTable } from '@/frontend/composables/useDataTable.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import {
        DropdownMenu,
        DropdownMenuCheckboxItem,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Label } from '@/frontend/components/ui/label';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { toast } from '@/frontend/components/ui/sonner';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';
    import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/frontend/components/ui/tabs';

    import TableCellViewer from './TableCellViewer.svelte';
    import { arrayMove, useSortableRows } from './useSortableRows.svelte';

    /**
     * define types
     */
    interface Props {
        data: Item[];
    }

    /**
     * define props
     */
    let { data: initialData }: Props = $props();

    /**
     * define variable
     *
     * The rows are local state seeded once from the prop (React's useState(() => initialData)), so drag-and-drop
     * can reorder them.
     */
    let data = $state.raw(untrack(() => initialData));
    const dataIds = $derived(data.map(({ id }) => id));

    const columns: ColumnDef<Item>[] = [
        { id: 'drag', cell: dragCell },
        { id: 'select', header: selectHeader, cell: selectCell, enableSorting: false, enableHiding: false },
        { accessorKey: 'header', header: 'Header', cell: headerCell, enableHiding: false },
        { accessorKey: 'type', header: 'Section Type', cell: typeCell },
        { accessorKey: 'status', header: 'Status', cell: statusCell },
        { accessorKey: 'target', header: targetHeader, cell: targetCell },
        { accessorKey: 'limit', header: limitHeader, cell: limitCell },
        { accessorKey: 'reviewer', header: 'Reviewer', cell: reviewerCell },
        { id: 'actions', cell: actionsCell },
    ];

    /**
     * define initialization
     */
    const sortableId = $props.id();

    const table = useDataTable({
        get data() {
            return data;
        },
        columns,
        getRowId: (row) => row.id.toString(),
        enableRowSelection: true,
    });

    const sortable = useSortableRows({
        get items() {
            return dataIds;
        },
        id: sortableId,
        onDragEnd: handleDragEnd,
    });

    /**
     * move the dropped row to the place of the row it was dropped over
     */
    function handleDragEnd(activeId: number | string, overId: number | string | null) {
        if (overId !== null && activeId !== overId) {
            data = arrayMove(data, dataIds.indexOf(activeId as number), dataIds.indexOf(overId as number));
        }
    }

    /**
     * the inline-edit save toast of the Target and Limit cells
     */
    function save(event: SubmitEvent, item: Item) {
        event.preventDefault();
        toast.promise(new Promise((resolve) => setTimeout(resolve, 1000)), {
            loading: `Saving ${item.header}`,
            success: 'Done',
            error: 'Error',
        });
    }
</script>

{#snippet dragCell({ row }: CellContext<Item>)}
    <Button {...sortable.handleProps(row.original.id)} variant="ghost" size="icon" class="size-7 text-muted-foreground hover:bg-transparent">
        <Icon name="tabler:grip-vertical" class="size-3 text-muted-foreground" />
        <span class="sr-only">Drag to reorder</span>
    </Button>
{/snippet}

{#snippet selectHeader({ table }: HeaderContext<Item>)}
    <div class="flex items-center justify-center">
        <Checkbox
            checked={table.getIsAllPageRowsSelected() || (table.getIsSomePageRowsSelected() && 'indeterminate')}
            onCheckedChange={(value) => table.toggleAllPageRowsSelected(!!value)}
            aria-label="Select all"
        />
    </div>
{/snippet}

{#snippet selectCell({ row }: CellContext<Item>)}
    <div class="flex items-center justify-center">
        <Checkbox checked={row.getIsSelected()} onCheckedChange={(value) => row.toggleSelected(!!value)} aria-label="Select row" />
    </div>
{/snippet}

{#snippet headerCell({ row }: CellContext<Item>)}
    <TableCellViewer item={row.original} />
{/snippet}

{#snippet typeCell({ row }: CellContext<Item>)}
    <div class="w-32">
        <Badge variant="outline" class="px-1.5 text-muted-foreground">{row.original.type}</Badge>
    </div>
{/snippet}

{#snippet statusCell({ row }: CellContext<Item>)}
    <Badge variant="outline" class="px-1.5 text-muted-foreground">
        {#if row.original.status === 'Done'}
            <Icon name="tabler:circle-check-filled" class="fill-green-500 dark:fill-green-400" />
        {:else}
            <Icon name="tabler:loader" />
        {/if}
        {row.original.status}
    </Badge>
{/snippet}

{#snippet targetHeader()}
    <div class="w-full text-right">Target</div>
{/snippet}

{#snippet limitHeader()}
    <div class="w-full text-right">Limit</div>
{/snippet}

{#snippet inlineInput(item: Item, field: 'target' | 'limit', label: string)}
    <form onsubmit={(event) => save(event, item)}>
        <Label for={`${item.id}-${field}`} class="sr-only">{label}</Label>
        <Input
            class="h-8 w-16 border-transparent bg-transparent text-right shadow-none hover:bg-input/30 focus-visible:border focus-visible:bg-background dark:bg-transparent dark:hover:bg-input/30 dark:focus-visible:bg-input/30"
            value={item[field]}
            id={`${item.id}-${field}`}
        />
    </form>
{/snippet}

{#snippet targetCell({ row }: CellContext<Item>)}
    {@render inlineInput(row.original, 'target', 'Target')}
{/snippet}

{#snippet limitCell({ row }: CellContext<Item>)}
    {@render inlineInput(row.original, 'limit', 'Limit')}
{/snippet}

{#snippet reviewerCell({ row }: CellContext<Item>)}
    {#if row.original.reviewer !== 'Assign reviewer'}
        {row.original.reviewer}
    {:else}
        <Label for={`${row.original.id}-reviewer`} class="sr-only">Reviewer</Label>
        <Select>
            <SelectTrigger class="w-38 **:data-[slot=select-value]:block **:data-[slot=select-value]:truncate" size="sm" id={`${row.original.id}-reviewer`}>
                <SelectValue placeholder="Assign reviewer" />
            </SelectTrigger>
            <SelectContent align="end">
                <SelectItem value="Eddie Lake">Eddie Lake</SelectItem>
                <SelectItem value="Jamik Tashpulatov">Jamik Tashpulatov</SelectItem>
            </SelectContent>
        </Select>
    {/if}
{/snippet}

{#snippet actionsCell()}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button {...props} variant="ghost" class="flex size-8 text-muted-foreground data-[state=open]:bg-muted" size="icon">
                    <Icon name="tabler:dots-vertical" />
                    <span class="sr-only">Open menu</span>
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-32">
            <DropdownMenuItem>Edit</DropdownMenuItem>
            <DropdownMenuItem>Make a copy</DropdownMenuItem>
            <DropdownMenuItem>Favorite</DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem variant="destructive">Delete</DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
{/snippet}

{#snippet flex<C>(content: Renderable<C> | undefined, context: C)}
    {#if typeof content === 'string'}{content}{:else if content}{@render content(context)}{/if}
{/snippet}

<Tabs defaultValue="outline" class="w-full flex-col justify-start gap-6">
    <div class="flex items-center justify-between px-4 lg:px-6">
        <Label for="view-selector" class="sr-only">View</Label>
        <Select defaultValue="outline">
            <SelectTrigger class="flex w-fit @4xl/main:hidden" size="sm" id="view-selector">
                <SelectValue placeholder="Select a view" />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="outline">Outline</SelectItem>
                <SelectItem value="past-performance">Past Performance</SelectItem>
                <SelectItem value="key-personnel">Key Personnel</SelectItem>
                <SelectItem value="focus-documents">Focus Documents</SelectItem>
            </SelectContent>
        </Select>
        <TabsList
            class="hidden **:data-[slot=badge]:size-5 **:data-[slot=badge]:rounded-full **:data-[slot=badge]:bg-muted-foreground/30 **:data-[slot=badge]:px-1 @4xl/main:flex"
        >
            <TabsTrigger value="outline">Outline</TabsTrigger>
            <TabsTrigger value="past-performance">Past Performance <Badge variant="secondary">3</Badge></TabsTrigger>
            <TabsTrigger value="key-personnel">Key Personnel <Badge variant="secondary">2</Badge></TabsTrigger>
            <TabsTrigger value="focus-documents">Focus Documents</TabsTrigger>
        </TabsList>
        <div class="flex items-center gap-2">
            <DropdownMenu>
                <DropdownMenuTrigger>
                    {#snippet child({ props })}
                        <Button {...props} variant="outline" size="sm">
                            <Icon name="tabler:layout-columns" />
                            <span class="hidden lg:inline">Customize Columns</span>
                            <span class="lg:hidden">Columns</span>
                            <Icon name="tabler:chevron-down" />
                        </Button>
                    {/snippet}
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end" class="w-56">
                    {#each table.getAllColumns().filter((column) => typeof column.accessorFn !== 'undefined' && column.getCanHide()) as column (column.id)}
                        <DropdownMenuCheckboxItem class="capitalize" checked={column.getIsVisible()} onCheckedChange={(value) => column.toggleVisibility(!!value)}>
                            {column.id}
                        </DropdownMenuCheckboxItem>
                    {/each}
                </DropdownMenuContent>
            </DropdownMenu>
            <Button variant="outline" size="sm">
                <Icon name="tabler:plus" />
                <span class="hidden lg:inline">Add Section</span>
            </Button>
        </div>
    </div>
    <TabsContent value="outline" class="relative flex flex-col gap-4 overflow-auto px-4 lg:px-6">
        <div class="overflow-hidden rounded-lg border">
            <Table>
                <TableHeader class="sticky top-0 z-10 bg-muted">
                    {#each table.getHeaderGroups() as headerGroup (headerGroup.id)}
                        <TableRow>
                            {#each headerGroup.headers as header (header.id)}
                                <TableHead colspan={header.colSpan}>
                                    {#if !header.isPlaceholder}
                                        {@render flex(header.column.columnDef.header, header.getContext())}
                                    {/if}
                                </TableHead>
                            {/each}
                        </TableRow>
                    {/each}
                </TableHeader>
                <TableBody class="**:data-[slot=table-cell]:first:w-8">
                    {#if table.getRowModel().rows.length}
                        {#each table.getRowModel().rows as row (row.id)}
                            <TableRow
                                data-state={row.getIsSelected() ? 'selected' : undefined}
                                data-dragging={sortable.isDragging(row.original.id)}
                                class="relative z-0 data-[dragging=true]:z-10 data-[dragging=true]:opacity-80"
                                style={sortable.rowStyle(row.original.id)}
                                {@attach sortable.row(row.original.id)}
                            >
                                {#each row.getVisibleCells() as cell (cell.id)}
                                    <TableCell>
                                        {#if cell.column.columnDef.cell}
                                            {@render flex(cell.column.columnDef.cell, cell.getContext())}
                                        {:else}
                                            {cell.renderValue()}
                                        {/if}
                                    </TableCell>
                                {/each}
                            </TableRow>
                        {/each}
                    {:else}
                        <TableRow>
                            <TableCell colspan={columns.length} class="h-24 text-center">No results.</TableCell>
                        </TableRow>
                    {/if}
                </TableBody>
            </Table>
            <div id={sortable.describedById} style="display: none;">{sortable.instructions}</div>
            <div
                id={sortable.liveRegionId}
                style="position: fixed; top: 0px; left: 0px; width: 1px; height: 1px; margin: -1px; border: 0px; padding: 0px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); clip-path: inset(100%); white-space: nowrap;"
                role="status"
                aria-live="assertive"
                aria-atomic="true"
            >
                {sortable.announcement}
            </div>
        </div>
        <div class="flex items-center justify-between px-4">
            <div class="hidden flex-1 text-sm text-muted-foreground lg:flex">
                {table.getFilteredSelectedRowModel().rows.length} of {table.getFilteredRowModel().rows.length} row(s) selected.
            </div>
            <div class="flex w-full items-center gap-8 lg:w-fit">
                <div class="hidden items-center gap-2 lg:flex">
                    <Label for="rows-per-page" class="text-sm font-medium">Rows per page</Label>
                    <Select value={`${table.state.pagination.pageSize}`} onValueChange={(value) => table.setPageSize(Number(value))}>
                        <SelectTrigger size="sm" class="w-20" id="rows-per-page">
                            <SelectValue placeholder={`${table.state.pagination.pageSize}`} />
                        </SelectTrigger>
                        <SelectContent side="top">
                            {#each [10, 20, 30, 40, 50] as pageSize (pageSize)}
                                <SelectItem value={`${pageSize}`}>{pageSize}</SelectItem>
                            {/each}
                        </SelectContent>
                    </Select>
                </div>
                <div class="flex w-fit items-center justify-center text-sm font-medium">
                    Page {table.state.pagination.pageIndex + 1} of {table.getPageCount()}
                </div>
                <div class="ml-auto flex items-center gap-2 lg:ml-0">
                    <Button variant="outline" class="hidden h-8 w-8 p-0 lg:flex" onclick={() => table.setPageIndex(0)} disabled={!table.getCanPreviousPage()}>
                        <span class="sr-only">Go to first page</span>
                        <Icon name="tabler:chevrons-left" />
                    </Button>
                    <Button variant="outline" class="size-8" size="icon" onclick={() => table.previousPage()} disabled={!table.getCanPreviousPage()}>
                        <span class="sr-only">Go to previous page</span>
                        <Icon name="tabler:chevron-left" />
                    </Button>
                    <Button variant="outline" class="size-8" size="icon" onclick={() => table.nextPage()} disabled={!table.getCanNextPage()}>
                        <span class="sr-only">Go to next page</span>
                        <Icon name="tabler:chevron-right" />
                    </Button>
                    <Button
                        variant="outline"
                        class="hidden size-8 lg:flex"
                        size="icon"
                        onclick={() => table.setPageIndex(table.getPageCount() - 1)}
                        disabled={!table.getCanNextPage()}
                    >
                        <span class="sr-only">Go to last page</span>
                        <Icon name="tabler:chevrons-right" />
                    </Button>
                </div>
            </div>
        </div>
    </TabsContent>
    <TabsContent value="past-performance" class="flex flex-col px-4 lg:px-6">
        <div class="aspect-video w-full flex-1 rounded-lg border border-dashed"></div>
    </TabsContent>
    <TabsContent value="key-personnel" class="flex flex-col px-4 lg:px-6">
        <div class="aspect-video w-full flex-1 rounded-lg border border-dashed"></div>
    </TabsContent>
    <TabsContent value="focus-documents" class="flex flex-col px-4 lg:px-6">
        <div class="aspect-video w-full flex-1 rounded-lg border border-dashed"></div>
    </TabsContent>
</Tabs>
