/**
 * define types
 */

/** cmdk's filter: a score between 0 (hidden) and 1 (best match) for an item value against the search */
export type CommandFilter = (value: string, search: string, keywords?: string[]) => number;
