/**
 * define import
 */
import type { StatusTone } from '@/frontend/types/components/page';

/**
 * define types
 */

/** one record of the command palette's server search (`/api/command/search`) */
export type CommandRecord = {
    id: number | string;
    title: string;
    subtitle: string | null;
    /** the page the row opens (an Inertia visit) */
    url: string;
    /** shown in a round avatar instead of an icon */
    initials?: string;
    icon?: string;
    badge?: { label: string; tone: StatusTone };
};

/** the records one module provider found, under its heading */
export type CommandRecordGroup = {
    key: string;
    label: string;
    items: CommandRecord[];
};

export type CommandSearchPayload = {
    groups: CommandRecordGroup[];
};

/** an "Add …" action of `/api/command/actions` */
export type CommandAction = {
    label: string;
    url: string;
    icon: string;
};

/** a menu page the operator may open, flattened from the sidebar tree */
export type CommandPage = {
    id: number;
    label: string;
    icon: string | null;
    href: string;
    external: boolean;
    /** where it sits in the menu: `Group › Parent` */
    path: string;
};

/** a piece of a label, `match` when it is part of the typed term */
export type CommandSegment = {
    /** offset in the label, the segment's stable key */
    at: number;
    text: string;
    match: boolean;
};
