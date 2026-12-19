/**
 * define types
 */

/** the colour of a stat card's icon box or delta pill */
export type StatTone = 'success' | 'destructive' | 'warning' | 'info' | 'neutral';

/** the direction of a stat card's delta: up and down draw an arrow, flat draws none */
export type StatTrend = 'up' | 'down' | 'flat';

/** the tint of a StatusBadge: green, amber, red, blue, indigo or grey */
export type StatusTone = 'success' | 'warning' | 'destructive' | 'info' | 'accent' | 'neutral';

/** the record states StatusBadge knows: each brings its tone and its `common.<status>` label */
export type RecordStatus = 'active' | 'inactive' | 'blocked' | 'archived';

/** one changed attribute of a history entry; values are raw (formatted by HistoryTimeline) */
export interface HistoryChange {
    field: string;
    before: unknown;
    after: unknown;
}

/** one audit row of a record's history, as `log-history.show` sends it */
export interface HistoryEntry {
    id: number;
    event: string;
    created_at: string | null;
    actor: { name: string; initials: string } | null;
    changes: HistoryChange[];
    ip: string | null;
    agent: string | null;
}

/** one page of a record's history: `next_before` is the cursor of the older page, `total` only on the first */
export interface HistoryPage {
    items: HistoryEntry[];
    next_before: number | null;
    total: number | null;
}
