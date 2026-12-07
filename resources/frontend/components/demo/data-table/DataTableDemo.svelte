<script lang="ts">
    /**
     * define import
     */
    import type { CellContext, ColumnDef, HeaderContext, Renderable } from '@/frontend/composables/useDataTable.svelte';

    import { useDataTable } from '@/frontend/composables/useDataTable.svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Checkbox } from '@/frontend/components/ui/checkbox';
    import {
        DropdownMenu,
        DropdownMenuCheckboxItem,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuLabel,
        DropdownMenuSeparator,
        DropdownMenuTrigger,
    } from '@/frontend/components/ui/dropdown-menu';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/frontend/components/ui/table';

    /**
     * define types
     */
    interface Payment {
        id: string;
        amount: number;
        status: 'pending' | 'processing' | 'success' | 'failed';
        email: string;
    }

    /**
     * define variable
     */
    const data: Payment[] = [
        { id: 'm5gr84i9', amount: 316, status: 'success', email: 'ken99@example.com' },
        { id: '3u1reuv4', amount: 242, status: 'success', email: 'Abe45@example.com' },
        { id: 'derv1ws0', amount: 837, status: 'processing', email: 'Monserrat44@example.com' },
        { id: '5kma53ae', amount: 874, status: 'success', email: 'Silas22@example.com' },
        { id: 'bhqecj4p', amount: 721, status: 'failed', email: 'carmella@example.com' },
    ];

    const columns: ColumnDef<Payment>[] = [
        { id: 'select', header: selectHeader, cell: selectCell, enableSorting: false, enableHiding: false },
        { accessorKey: 'status', header: 'Status', cell: statusCell },
        { accessorKey: 'email', header: emailHeader, cell: emailCell },
        { accessorKey: 'amount', header: amountHeader, cell: amountCell },
        { id: 'actions', enableHiding: false, cell: actionsCell },
    ];

    /**
     * define initialization
     */
    const table = useDataTable({ data, columns });

    /**
     * format an amount as US dollars
     */
    function formatAmount(amount: number): string {
        return new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }).format(amount);
    }
</script>

{#snippet selectHeader({ table }: HeaderContext<Payment>)}
    <Checkbox
        checked={table.getIsAllPageRowsSelected() || (table.getIsSomePageRowsSelected() && 'indeterminate')}
        onCheckedChange={(value) => table.toggleAllPageRowsSelected(!!value)}
        aria-label="Select all"
    />
{/snippet}

{#snippet selectCell({ row }: CellContext<Payment>)}
    <Checkbox checked={row.getIsSelected()} onCheckedChange={(value) => row.toggleSelected(!!value)} aria-label="Select row" />
{/snippet}

{#snippet statusCell({ row }: CellContext<Payment>)}
    <div class="capitalize">{row.getValue('status')}</div>
{/snippet}

{#snippet emailHeader({ column }: HeaderContext<Payment>)}
    <Button variant="ghost" onclick={() => column.toggleSorting(column.getIsSorted() === 'asc')}>
        Email
        <Icon name="arrow-up-down" />
    </Button>
{/snippet}

{#snippet emailCell({ row }: CellContext<Payment>)}
    <div class="lowercase">{row.getValue('email')}</div>
{/snippet}

{#snippet amountHeader()}
    <div class="text-right">Amount</div>
{/snippet}

{#snippet amountCell({ row }: CellContext<Payment>)}
    <div class="text-right font-medium">{formatAmount(parseFloat(row.getValue('amount')))}</div>
{/snippet}

{#snippet actionsCell({ row }: CellContext<Payment>)}
    <DropdownMenu>
        <DropdownMenuTrigger>
            {#snippet child({ props })}
                <Button variant="ghost" class="h-8 w-8 p-0" {...props}>
                    <span class="sr-only">Open menu</span>
                    <Icon name="ellipsis" />
                </Button>
            {/snippet}
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end">
            <DropdownMenuLabel>Actions</DropdownMenuLabel>
            <DropdownMenuItem onclick={() => navigator.clipboard.writeText(row.original.id)}>Copy payment ID</DropdownMenuItem>
            <DropdownMenuSeparator />
            <DropdownMenuItem>View customer</DropdownMenuItem>
            <DropdownMenuItem>View payment details</DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
{/snippet}

{#snippet flex<C>(content: Renderable<C> | undefined, context: C)}
    {#if typeof content === 'string'}{content}{:else if content}{@render content(context)}{/if}
{/snippet}

<div class="w-full">
    <div class="flex items-center py-4">
        <Input
            placeholder="Filter emails..."
            value={(table.getColumn('email')?.getFilterValue() as string) ?? ''}
            oninput={(event) => table.getColumn('email')?.setFilterValue(event.currentTarget.value)}
            class="max-w-sm"
        />
        <DropdownMenu>
            <DropdownMenuTrigger>
                {#snippet child({ props })}
                    <Button variant="outline" class="ml-auto" {...props}>
                        Columns <Icon name="chevron-down" />
                    </Button>
                {/snippet}
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {#each table.getAllColumns().filter((column) => column.getCanHide()) as column (column.id)}
                    <DropdownMenuCheckboxItem class="capitalize" checked={column.getIsVisible()} onCheckedChange={(value) => column.toggleVisibility(!!value)}>
                        {column.id}
                    </DropdownMenuCheckboxItem>
                {/each}
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
    <div class="overflow-hidden rounded-md border">
        <Table>
            <TableHeader>
                {#each table.getHeaderGroups() as headerGroup (headerGroup.id)}
                    <TableRow>
                        {#each headerGroup.headers as header (header.id)}
                            <TableHead>
                                {#if !header.isPlaceholder}
                                    {@render flex(header.column.columnDef.header, header.getContext())}
                                {/if}
                            </TableHead>
                        {/each}
                    </TableRow>
                {/each}
            </TableHeader>
            <TableBody>
                {#if table.getRowModel().rows.length}
                    {#each table.getRowModel().rows as row (row.id)}
                        <TableRow data-state={row.getIsSelected() ? 'selected' : undefined}>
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
    </div>
    <div class="flex items-center justify-end space-x-2 py-4">
        <div class="flex-1 text-sm text-muted-foreground">
            {table.getFilteredSelectedRowModel().rows.length} of {table.getFilteredRowModel().rows.length} row(s) selected.
        </div>
        <div class="space-x-2">
            <Button variant="outline" size="sm" onclick={() => table.previousPage()} disabled={!table.getCanPreviousPage()}>Previous</Button
            ><Button variant="outline" size="sm" onclick={() => table.nextPage()} disabled={!table.getCanNextPage()}>Next</Button>
        </div>
    </div>
</div>
