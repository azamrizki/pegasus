/**
 * define types
 */

/** the colour of a stat card's icon box or delta pill */
export type StatTone = 'success' | 'destructive' | 'warning' | 'info' | 'violet' | 'neutral';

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
    /** the viewer may set this field back to `before` */
    restorable: boolean;
}

/** one audit row of a record's history, as `log-history.show` sends it */
export interface HistoryEntry {
    id: number;
    event: string;
    created_at: string | null;
    actor: { name: string; initials: string } | null;
    changes: HistoryChange[];
    /** an update with at least one restorable change */
    restorable: boolean;
    /** the entry this one put values back from */
    restored_from: { id: number; created_at: string | null } | null;
    ip: string | null;
    agent: string | null;
}

/**
 * one page of a record's history: `next_before` is the cursor of the older page, `total` only on the first;
 * `can_restore` when the viewer may put values back now, with the record's present values of the restorable fields
 * in `current` (raw, like `before` / `after`)
 */
export interface HistoryPage {
    items: HistoryEntry[];
    next_before: number | null;
    total: number | null;
    can_restore: boolean;
    current: Record<string, unknown> | null;
}
