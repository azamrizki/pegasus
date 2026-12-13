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
