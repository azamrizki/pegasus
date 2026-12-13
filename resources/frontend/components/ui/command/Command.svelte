<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { HTMLAttributes } from 'svelte/elements';
    import type { CommandFilter } from '@/frontend/types/components/ui/command';

    import { onMount, tick } from 'svelte';
    import { SvelteMap, SvelteSet } from 'svelte/reactivity';

    import { commandScore } from '@/frontend/lib/ui/command/commandScore';
    import { setCommandContext, setCommandGroupContext } from '@/frontend/lib/ui/command/context';

    /**
     * define types
     *
     * cmdk's Command root. `value` is the highlighted item, not the search (that lives on CommandInput).
     */
    interface Props extends HTMLAttributes<HTMLDivElement> {
        label?: string;
        shouldFilter?: boolean;
        filter?: CommandFilter;
        defaultValue?: string;
        value?: string;
        onValueChange?: (value: string) => void;
        loop?: boolean;
        disablePointerSelection?: boolean;
        vimBindings?: boolean;
        ref?: HTMLDivElement | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        label,
        shouldFilter = true,
        filter,
        defaultValue = '',
        value = $bindable(defaultValue),
        onValueChange,
        loop = false,
        disablePointerSelection = false,
        vimBindings = true,
        ref = $bindable(null),
        class: className,
        children,
        onkeydown,
        ...rest
    }: Props = $props();

    /**
     * define variable
     *
     * Like cmdk, the item registry is plain (it never drives the template); only the scores, the visible groups
     * and the visible count are reactive, because items, groups and CommandEmpty render from them.
     */
    const GROUP_SELECTOR = '[cmdk-group=""]';
    const GROUP_ITEMS_SELECTOR = '[cmdk-group-items=""]';
    const GROUP_HEADING_SELECTOR = '[cmdk-group-heading=""]';
    const ITEM_SELECTOR = '[cmdk-item=""]';
    const VALID_ITEM_SELECTOR = `${ITEM_SELECTOR}:not([aria-disabled="true"])`;
    const SELECT_EVENT = 'cmdk-item-select';
    const VALUE_ATTR = 'data-value';
    const srOnly = 'position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0, 0, 0, 0);white-space:nowrap;border-width:0';

    const id = $props.id();
    const listId = `${id}-list`;
    const labelId = `${id}-label`;
    const inputId = `${id}-input`;

    let search = $state('');
    let selectedItemId = $state<string | undefined>();
    let filteredCount = $state(0);
    let listInner: HTMLElement | null = null;

    const scores = new SvelteMap<string, number>();
    const filteredGroups = new SvelteSet<string>();
    const allItems = new Set<string>();
    const allGroups = new Map<string, Set<string>>();
    const ids = new Map<string, { value: string; keywords: string[] }>();

    /**
     * cmdk batches work into the next layout effect, keyed so a burst of mounts runs each job once. Here the
     * batch runs after Svelte has applied pending DOM updates; jobs queued while it runs join the same pass.
     */
    const jobs = new Map<number, () => void>();
    let flushQueued = false;

    /**
     * define injection
     */
    setCommandGroupContext(null);
    setCommandContext({
        get search() {
            return search;
        },
        get value() {
            return value;
        },
        get selectedItemId() {
            return selectedItemId;
        },
        get filteredCount() {
            return filteredCount;
        },
        get shouldFilter() {
            return shouldFilter;
        },
        get disablePointerSelection() {
            return disablePointerSelection;
        },
        listId,
        labelId,
        inputId,
        get listInner() {
            return listInner;
        },
        set listInner(node) {
            listInner = node;
        },
        setSearch,
        select: setValue,
        registerItem,
        registerGroup,
        setItemValue,
        isItemVisible: (itemId) => (scores.get(itemId) ?? 0) > 0,
        isGroupVisible: (groupId) => filteredGroups.has(groupId),
    });

    onMount(() => schedule(6, scrollSelectedIntoView));

    /**
     * queue a job for the next batch
     */
    function schedule(key: number, job: () => void) {
        jobs.set(key, job);
        if (flushQueued) return;
        flushQueued = true;
        tick().then(flush);
    }

    /**
     * run the queued jobs in insertion order, including the ones they queue themselves
     */
    function flush() {
        flushQueued = false;
        for (const [key, job] of jobs) {
            jobs.delete(key);
            job();
        }
    }

    /**
     * new search: filter now, then sort and highlight the best match once the DOM shows the result
     */
    function setSearch(next: string) {
        if (Object.is(search, next)) return;
        search = next;
        filterItems();
        schedule(1, () => {
            sort();
            selectFirstItem();
        });
    }

    /**
     * highlight an item; `keepScroll` (pointer moves, clicks) leaves the list where it is
     */
    function setValue(next: string | undefined, keepScroll = false) {
        const nextValue = next ?? '';
        if (Object.is(value, nextValue)) return;
        value = nextValue;

        /** keep focus on the input (or the list) so assistive technology follows aria-activedescendant */
        const active = document.activeElement;
        if (active?.hasAttribute('cmdk-input') || active?.hasAttribute('cmdk-root')) {
            const input = document.getElementById(inputId);
            if (input) input.focus();
            else document.getElementById(listId)?.focus();
        }

        schedule(7, () => {
            selectedItemId = getSelectedItem()?.id;
        });
        if (!keepScroll) schedule(5, scrollSelectedIntoView);
        onValueChange?.(nextValue);
    }

    /**
     * an item mounted: refilter, resort and highlight the first one if nothing is highlighted yet
     */
    function registerItem(itemId: string, groupId: string | undefined) {
        allItems.add(itemId);
        if (groupId) {
            const group = allGroups.get(groupId);
            if (group) group.add(itemId);
            else allGroups.set(groupId, new Set([itemId]));
        }

        schedule(3, () => {
            filterItems();
            sort();
            if (!value) selectFirstItem();
        });

        return () => {
            ids.delete(itemId);
            allItems.delete(itemId);
            scores.delete(itemId);
            const selectedItem = getSelectedItem();
            schedule(4, () => {
                filterItems();
                if (selectedItem?.getAttribute('id') === itemId) selectFirstItem();
            });
        };
    }

    /**
     * a group mounted: track its items so it can hide when none of them matches
     */
    function registerGroup(groupId: string) {
        if (!allGroups.has(groupId)) allGroups.set(groupId, new Set());
        return () => {
            ids.delete(groupId);
            allGroups.delete(groupId);
        };
    }

    /**
     * keep an item's value and keywords (and its score) up to date
     */
    function setItemValue(itemId: string, itemValue: string, keywords: string[]) {
        if (itemValue === ids.get(itemId)?.value) return;
        ids.set(itemId, { value: itemValue, keywords });
        scores.set(itemId, score(itemValue, keywords));
        schedule(2, sort);
    }

    /**
     * score a value against the current search with the consumer's filter or command-score
     */
    function score(itemValue: string, keywords: string[]) {
        return itemValue ? (filter ?? commandScore)(itemValue, search, keywords) : 0;
    }

    /**
     * score every item and record which groups still have a visible one
     */
    function filterItems() {
        if (!search || !shouldFilter) {
            filteredCount = allItems.size;
            return;
        }

        let itemCount = 0;
        for (const itemId of allItems) {
            const entry = ids.get(itemId);
            const rank = score(entry?.value ?? '', entry?.keywords ?? []);
            scores.set(itemId, rank);
            if (rank > 0) itemCount++;
        }

        filteredGroups.clear();
        for (const [groupId, group] of allGroups) {
            for (const itemId of group) {
                if ((scores.get(itemId) ?? 0) > 0) {
                    filteredGroups.add(groupId);
                    break;
                }
            }
        }

        filteredCount = itemCount;
    }

    /**
     * move the visible items in score order, inside their group or the list, like cmdk does.
     *
     * cmdk also tries to reorder the groups, but looks them up by an id they never carry, so on ui.shadcn.com
     * the groups keep their order. That observable behaviour is kept here.
     */
    function sort() {
        if (!search || !shouldFilter || !listInner) return;
        const list = listInner;

        getValidItems()
            .sort((a, b) => (scores.get(b.id) ?? 0) - (scores.get(a.id) ?? 0))
            .forEach((item) => {
                const group = item.closest(GROUP_ITEMS_SELECTOR);
                const parent = group ?? list;
                const node = item.parentElement === parent ? item : item.closest(`${GROUP_ITEMS_SELECTOR} > *`);
                if (node) parent.appendChild(node);
            });
    }

    /**
     * highlight the first enabled item in DOM order
     */
    function selectFirstItem() {
        const item = getValidItems().find((node) => node.getAttribute('aria-disabled') !== 'true');
        setValue(item?.getAttribute(VALUE_ATTR) || undefined);
    }

    /**
     * bring the highlighted item (and its group heading when it is the group's first item) into view
     */
    function scrollSelectedIntoView() {
        const item = getSelectedItem();
        if (!item) return;
        if (item.parentElement?.firstChild === item) {
            item.closest(GROUP_SELECTOR)?.querySelector(GROUP_HEADING_SELECTOR)?.scrollIntoView({ block: 'nearest' });
        }
        item.scrollIntoView({ block: 'nearest' });
    }

    /**
     * the highlighted item element
     */
    function getSelectedItem() {
        return listInner?.querySelector<HTMLElement>(`${ITEM_SELECTOR}[aria-selected="true"]`) ?? undefined;
    }

    /**
     * the enabled item elements in DOM order
     */
    function getValidItems() {
        return Array.from(listInner?.querySelectorAll<HTMLElement>(VALID_ITEM_SELECTOR) ?? []);
    }

    /**
     * highlight the enabled item at `index`
     */
    function updateSelectedToIndex(index: number) {
        const item = getValidItems()[index];
        if (item) setValue(item.getAttribute(VALUE_ATTR) ?? undefined);
    }

    /**
     * move the highlight by one item, wrapping around when `loop` is on
     */
    function updateSelectedByItem(change: 1 | -1) {
        const selected = getSelectedItem();
        const items = getValidItems();
        const index = items.findIndex((item) => item === selected);
        let next = items[index + change];
        if (loop) {
            next = index + change < 0 ? items[items.length - 1] : index + change === items.length ? items[0] : items[index + change];
        }
        if (next) setValue(next.getAttribute(VALUE_ATTR) ?? undefined);
    }

    /**
     * move the highlight to the first enabled item of the next or previous group
     */
    function updateSelectedByGroup(change: 1 | -1) {
        let group = getSelectedItem()?.closest(GROUP_SELECTOR) ?? null;
        let item: HTMLElement | null = null;
        while (group && !item) {
            group = change > 0 ? findSibling(group, 'nextElementSibling') : findSibling(group, 'previousElementSibling');
            item = group?.querySelector<HTMLElement>(VALID_ITEM_SELECTOR) ?? null;
        }
        if (item) setValue(item.getAttribute(VALUE_ATTR) ?? undefined);
        else updateSelectedByItem(change);
    }

    /**
     * the closest sibling group in one direction
     */
    function findSibling(element: Element, direction: 'nextElementSibling' | 'previousElementSibling') {
        let sibling = element[direction];
        while (sibling) {
            if (sibling.matches(GROUP_SELECTOR)) return sibling;
            sibling = sibling[direction];
        }
        return null;
    }

    /**
     * down: the next item, ⌘ the last one, ⌥ the next group
     */
    function next(event: KeyboardEvent) {
        event.preventDefault();
        if (event.metaKey) updateSelectedToIndex(getValidItems().length - 1);
        else if (event.altKey) updateSelectedByGroup(1);
        else updateSelectedByItem(1);
    }

    /**
     * up: the previous item, ⌘ the first one, ⌥ the previous group
     */
    function prev(event: KeyboardEvent) {
        event.preventDefault();
        if (event.metaKey) updateSelectedToIndex(0);
        else if (event.altKey) updateSelectedByGroup(-1);
        else updateSelectedByItem(-1);
    }

    /**
     * cmdk's key bindings; nothing happens while an IME is composing
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLDivElement }) {
        onkeydown?.(event);
        if (event.defaultPrevented || event.isComposing || event.keyCode === 229) return;

        switch (event.key) {
            case 'n':
            case 'j':
                if (vimBindings && event.ctrlKey) next(event);
                break;
            case 'ArrowDown':
                next(event);
                break;
            case 'p':
            case 'k':
                if (vimBindings && event.ctrlKey) prev(event);
                break;
            case 'ArrowUp':
                prev(event);
                break;
            case 'Home':
                event.preventDefault();
                updateSelectedToIndex(0);
                break;
            case 'End':
                event.preventDefault();
                updateSelectedToIndex(getValidItems().length - 1);
                break;
            case 'Enter': {
                event.preventDefault();
                getSelectedItem()?.dispatchEvent(new Event(SELECT_EVENT));
            }
        }
    }
</script>

<div bind:this={ref} tabindex="-1" data-slot="command" class={['ui-command', className]} {...rest} {...{ 'cmdk-root': '' }} onkeydown={handleKeydown}>
    <label {...{ 'cmdk-label': '' }} for={inputId} id={labelId} style={srOnly}>{label}</label>
    {@render children?.()}
</div>
