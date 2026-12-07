/**
 * define import
 */
import type { Table } from '@/frontend/composables/useTable.svelte';

import { createContext } from 'svelte';

/**
 * define export
 *
 * The table a `<DataTable>` renders, for the parts that live in its snippets (DataTableFilter's changed dot).
 */
export const [getTableContext, setTableContext] = createContext<Table<unknown>>();
