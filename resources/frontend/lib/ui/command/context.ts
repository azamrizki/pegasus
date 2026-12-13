/**
 * define import
 */
import { createContext } from 'svelte';

/**
 * define types
 */
export interface CommandContext {
    readonly search: string;
    /** value of the highlighted item ('' when none) */
    readonly value: string;
    /** id of the highlighted item, for aria-activedescendant */
    readonly selectedItemId: string | undefined;
    /** number of items the current search shows */
    readonly filteredCount: number;
    readonly shouldFilter: boolean;
    readonly disablePointerSelection: boolean;
    readonly listId: string;
    readonly labelId: string;
    readonly inputId: string;
    /** the list's cmdk-list-sizer: items are queried and sorted inside it */
    listInner: HTMLElement | null;
    setSearch: (search: string) => void;
    select: (value: string, keepScroll?: boolean) => void;
    registerItem: (id: string, groupId: string | undefined) => () => void;
    registerGroup: (id: string) => () => void;
    setItemValue: (id: string, value: string, keywords: string[]) => void;
    isItemVisible: (id: string) => boolean;
    isGroupVisible: (id: string) => boolean;
}

export interface CommandGroupContext {
    readonly id: string;
    readonly forceMount: boolean;
}

/**
 * define export
 */
export const [getCommandContext, setCommandContext] = createContext<CommandContext>();
export const [getCommandGroupContext, setCommandGroupContext] = createContext<CommandGroupContext | null>();
