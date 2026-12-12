<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ComboboxItemRecord } from '@/frontend/lib/form/controls/combobox/context';
    import type { ComboboxChangeReason, ComboboxFilter } from '@/frontend/types/components/form/controls/combobox';

    import { tick, untrack } from 'svelte';
    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import { setComboboxContext } from '@/frontend/lib/form/controls/combobox/context';
    import {
        VISUALLY_HIDDEN,
        getCollatorFilter,
        isGroupedItems,
        itemEquals,
        stringifyAsLabel,
        stringifyAsValue,
    } from '@/frontend/lib/form/controls/combobox/utils';

    /**
     * define types
     *
     * base-ui's Combobox.Root: renders no element of its own, only the hidden form input after its children.
     * `value` and `inputValue` and `open` are bindable (base-ui: value/defaultValue/onValueChange, ...).
     * Items are any values; give `items` to let the combobox filter them (ComboboxList then renders its
     * `children` snippet once per filtered item), or render ComboboxItem parts yourself.
     */
    interface Props {
        multiple?: boolean;
        value?: unknown;
        defaultValue?: unknown;
        onValueChange?: (value: unknown, reason: ComboboxChangeReason) => void;
        items?: readonly unknown[];
        filter?: ComboboxFilter | null;
        limit?: number;
        itemToStringLabel?: (item: unknown) => string;
        itemToStringValue?: (item: unknown) => string;
        isItemEqualToValue?: (item: unknown, value: unknown) => boolean;
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean, reason: ComboboxChangeReason) => void;
        inputValue?: string;
        defaultInputValue?: string;
        onInputValueChange?: (value: string, reason: ComboboxChangeReason) => void;
        onItemHighlighted?: (value: unknown, index: number) => void;
        autoHighlight?: boolean;
        highlightItemOnHover?: boolean;
        loopFocus?: boolean;
        openOnInputClick?: boolean;
        disabled?: boolean;
        readOnly?: boolean;
        required?: boolean;
        name?: string;
        form?: string;
        id?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        multiple = false,
        itemToStringLabel,
        itemToStringValue,
        defaultValue,
        value = $bindable(defaultValue ?? (multiple ? [] : null)),
        onValueChange,
        items,
        filter,
        limit = -1,
        isItemEqualToValue = Object.is,
        defaultOpen = false,
        open = $bindable(defaultOpen),
        onOpenChange,
        defaultInputValue,
        inputValue = $bindable(defaultInputValue ?? (multiple ? '' : stringifyAsLabel(value, itemToStringLabel))),
        onInputValueChange,
        onItemHighlighted,
        autoHighlight = false,
        highlightItemOnHover = true,
        loopFocus = true,
        openOnInputClick = true,
        disabled = false,
        readOnly = false,
        required = false,
        name,
        form,
        id: idProp,
        children,
    }: Props = $props();

    /**
     * define initialization
     */
    const popper = usePopper();
    const collator = getCollatorFilter();

    /**
     * define variable
     *
     * `closeQuery` freezes the filter while the popup plays its exit animation; `queryChangedAfterOpen` is
     * base-ui's flag that the user typed since opening (until then a single selection's label shows every item).
     */
    const uid = $props.id();
    const rootId = $derived(idProp ?? uid);
    const listId = $derived(`${rootId}-list`);

    let highlightedIndex = $state<number | null>(null);
    let queryChangedAfterOpen = $state(false);
    let closeQuery = $state<string | null>(null);
    let records = $state.raw<ComboboxItemRecord[]>([]);
    let mounted = $state(false);
    let inputElement = $state.raw<HTMLInputElement | null>(null);
    let inputGroupElement = $state.raw<HTMLElement | null>(null);
    let triggerElement = $state.raw<HTMLElement | null>(null);
    let clearElement = $state.raw<HTMLElement | null>(null);
    let chipsElement = $state.raw<HTMLElement | null>(null);
    let listElement = $state.raw<HTMLElement | null>(null);
    let popupElement = $state.raw<HTMLElement | null>(null);
    let inputInsidePopup = $state(false);
    let hadInputClear = false;
    let pointerDownItem: HTMLElement | null = null;

    const single = $derived(!multiple);
    const query = $derived(!open && closeQuery !== null ? closeQuery : String(inputValue).trim());
    const selectedLabel = $derived(single ? stringifyAsLabel(value, itemToStringLabel) : '');
    const bypassFiltering = $derived(
        single &&
            !queryChangedAfterOpen &&
            query !== '' &&
            selectedLabel.length === query.length &&
            collator.contains(selectedLabel, query),
    );
    const filterQuery = $derived(bypassFiltering ? '' : query);
    const matches = $derived<ComboboxFilter>(
        filter === null
            ? () => true
            : (filter ?? ((item, text) => item != null && collator.contains(item, text, itemToStringLabel))),
    );

    const filteredItems = $derived.by((): readonly unknown[] => {
        if (!items) return [];
        const keep = (list: readonly unknown[], max: number) => {
            const kept: unknown[] = [];
            for (const item of list) {
                if (kept.length >= max) break;
                if (filterQuery === '' || matches(item, filterQuery, itemToStringLabel)) kept.push(item);
            }
            return kept;
        };
        if (isGroupedItems(items)) {
            const groups: unknown[] = [];
            let count = 0;
            for (const group of items) {
                if (limit > -1 && count >= limit) break;
                const kept = keep(group.items, limit > -1 ? limit - count : Infinity);
                if (kept.length) {
                    groups.push({ ...group, items: kept });
                    count += kept.length;
                }
            }
            return groups;
        }
        return keep(items, limit > -1 ? limit : Infinity);
    });

    const hasSelectedValue = $derived(multiple ? Array.isArray(value) && value.length > 0 : value != null);
    const activeIndex = $derived(
        highlightedIndex !== null && highlightedIndex < records.length ? highlightedIndex : null,
    );
    const serializedValue = $derived(
        Array.isArray(value) && multiple ? '' : stringifyAsValue(value, itemToStringValue),
    );

    /**
     * the item value is (one of) the selected value(s)
     */
    function isSelected(itemValue: unknown): boolean {
        if (Array.isArray(value) && multiple) {
            return value.some((selected) => itemEquals(itemValue, selected, isItemEqualToValue));
        }
        return itemEquals(itemValue, value, isItemEqualToValue);
    }

    /**
     * index of the first selected item in rendered order (base-ui's selectedIndex)
     */
    function selectedIndex(): number | null {
        const index = records.findIndex((record) => isSelected(record.value));
        return index === -1 ? null : index;
    }

    /**
     * the label of an item value
     */
    function label(item: unknown): string {
        return stringifyAsLabel(item, itemToStringLabel);
    }

    /**
     * move the highlight (base-ui's activeIndex), scrolling the item into view for keyboard navigation
     */
    function highlight(index: number | null, scroll = false) {
        if (index === highlightedIndex) return;
        highlightedIndex = index;
        if (index === null) return;
        const record = records[index];
        if (scroll) record?.node.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        onItemHighlighted?.(record?.value, index);
    }

    /**
     * write the input text
     */
    function setInputValue(next: string, reason: ComboboxChangeReason, event?: Event) {
        onInputValueChange?.(next, reason);
        hadInputClear = reason === 'input-clear';
        if (reason === 'input-change') {
            if (open && closeQuery !== null) closeQuery = null;
            const inputType = (event as InputEvent | undefined)?.inputType;
            const typed = event?.type === 'compositionend' || (!!inputType && inputType !== 'insertReplacementText');
            if (typed) {
                const hasQuery = next.trim() !== '';
                if (hasQuery) queryChangedAfterOpen = true;
                if (listElement) listElement.scrollTop = 0;
                if (hasQuery && autoHighlight) {
                    void tick().then(() => {
                        if (open && records.length && String(inputValue).trim() !== '') highlight(0);
                    });
                }
            }
        }
        inputValue = next;
    }

    /**
     * open or close; on open the selected item (or the first/last for arrow keys) gets the highlight
     */
    function setOpen(next: boolean, reason: ComboboxChangeReason, openHighlight?: 'first' | 'last') {
        if (open === next) return;
        if (next && disabled) return;
        onOpenChange?.(next, reason);
        if (next && closeQuery !== null) {
            if (reason !== 'input-change') {
                const clears =
                    inputInsidePopup &&
                    inputValue !== '' &&
                    (String(inputValue).trim() === closeQuery || inputValue === selectedLabel);
                if (clears || inputValue === '' || (!inputInsidePopup && single && inputValue === selectedLabel)) {
                    queryChangedAfterOpen = false;
                }
                closeQuery = null;
                if (clears) setInputValue('', 'input-clear');
            } else {
                closeQuery = null;
            }
        }
        if (!next && queryChangedAfterOpen) {
            closeQuery = query;
            if (single && query === '') queryChangedAfterOpen = false;
            if (multiple) {
                if (inputInsidePopup) highlightedIndex = null;
                else setInputValue('', 'input-clear');
            }
        }
        open = next;
        if (next && !queryChangedAfterOpen) {
            void tick().then(() => {
                if (!open || highlightedIndex !== null) return;
                const selected = selectedIndex();
                let index: number | null = selected;
                if (openHighlight === 'first') index = selected ?? (records.length ? 0 : null);
                if (openHighlight === 'last') index = selected ?? (records.length ? records.length - 1 : null);
                if (index !== null) highlight(index, true);
            });
        }
    }

    /**
     * write the selected value (a single selection also fills the input outside the popup)
     */
    function setValue(next: unknown, reason: ComboboxChangeReason) {
        value = next;
        onValueChange?.(next, reason);
        if (single && !inputInsidePopup) setInputValue(label(next), reason);
    }

    /**
     * an item was chosen: toggle it in multiple mode, else select it and close
     */
    function select(itemValue: unknown) {
        if (multiple) {
            const current = Array.isArray(value) ? value : [];
            const wasSelected = current.some((selected) => itemEquals(itemValue, selected, isItemEqualToValue));
            const next = wasSelected
                ? current.filter((selected) => !itemEquals(itemValue, selected, isItemEqualToValue))
                : [...current, itemValue];
            setValue(next, 'item-press');
            const wasFiltering = inputElement ? inputElement.value.trim() !== '' : false;
            if (!wasFiltering) return;
            if (inputInsidePopup) {
                setInputValue('', 'input-clear');
                void tick().then(() => {
                    const index = records.findIndex((record) => itemEquals(record.value, itemValue, isItemEqualToValue));
                    highlightedIndex = index === -1 ? null : index;
                });
            } else {
                setOpen(false, 'item-press');
            }
            return;
        }
        setValue(itemValue, 'item-press');
        setOpen(false, 'item-press');
    }

    /**
     * ArrowUp/ArrowDown move the highlight (looping through "no highlight" like floating-ui's allowEscape);
     * Enter picks the highlighted item
     */
    function navigate(event: KeyboardEvent) {
        if (event.key === 'Enter') {
            if (!open) return;
            if (activeIndex === null) {
                setOpen(false, 'none');
                return;
            }
            event.preventDefault();
            event.stopPropagation();
            records[activeIndex]?.node.click();
            return;
        }
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
        event.preventDefault();
        if (!open) {
            setOpen(true, 'list-navigation', event.key === 'ArrowDown' ? 'first' : 'last');
            return;
        }
        const count = records.length;
        if (!count) return;
        const allowEscape = loopFocus && !autoHighlight;
        const current = activeIndex;
        let next: number | null;
        if (event.key === 'ArrowDown') {
            if (current === null) next = 0;
            else if (current + 1 < count) next = current + 1;
            else next = loopFocus ? (allowEscape ? null : 0) : current;
        } else if (current === null) {
            next = count - 1;
        } else if (current > 0) {
            next = current - 1;
        } else {
            next = loopFocus ? (allowEscape ? null : count - 1) : current;
        }
        highlight(next, true);
    }

    /**
     * register a rendered item, keeping the list in document order
     */
    function register(record: ComboboxItemRecord) {
        records = [...untrack(() => records), record].sort((a, b) =>
            a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1,
        );
        return () => {
            records = untrack(() => records).filter((item) => item !== record);
        };
    }

    /**
     * base-ui's close cleanup, run once the popup has unmounted: reset the highlight and the query, then put
     * the selected label back into a single combobox's input (or empty it)
     */
    function onPopupUnmount() {
        queryChangedAfterOpen = false;
        closeQuery = null;
        highlightedIndex = null;
        if (open) return;
        if (multiple && inputElement && inputElement.value !== '' && !hadInputClear) setInputValue('', 'input-clear');
        if (single) {
            if (inputInsidePopup) {
                if (inputElement && inputElement.value !== '') setInputValue('', 'input-clear');
            } else if (inputValue !== selectedLabel) {
                setInputValue(selectedLabel, selectedLabel === '' ? 'input-clear' : 'none');
            }
        }
    }

    /**
     * the form input forwards focus to the visible control
     */
    function focusControl() {
        (inputInsidePopup ? triggerElement : (inputElement ?? triggerElement))?.focus();
    }

    /**
     * define injection
     */
    setComboboxContext({
        get id() {
            return rootId;
        },
        get listId() {
            return listId;
        },
        popper,
        get open() {
            return open;
        },
        get multiple() {
            return multiple;
        },
        get disabled() {
            return disabled;
        },
        get readOnly() {
            return readOnly;
        },
        get required() {
            return required;
        },
        get name() {
            return name;
        },
        get form() {
            return form;
        },
        get openOnInputClick() {
            return openOnInputClick;
        },
        get autoHighlight() {
            return autoHighlight;
        },
        get highlightItemOnHover() {
            return highlightItemOnHover;
        },
        get value() {
            return value;
        },
        get inputValue() {
            return String(inputValue);
        },
        get hasSelectedValue() {
            return hasSelectedValue;
        },
        get filteredItems() {
            return filteredItems;
        },
        get hasItems() {
            return items !== undefined;
        },
        get listEmpty() {
            return filteredItems.length === 0;
        },
        get highlightedIndex() {
            return activeIndex;
        },
        get items() {
            return records;
        },
        get popupSide() {
            return mounted ? popper.placedSide : null;
        },
        get mounted() {
            return mounted;
        },
        set mounted(next) {
            mounted = next;
        },
        get inputElement() {
            return inputElement;
        },
        set inputElement(node) {
            inputElement = node;
        },
        get inputGroupElement() {
            return inputGroupElement;
        },
        set inputGroupElement(node) {
            inputGroupElement = node;
        },
        get triggerElement() {
            return triggerElement;
        },
        set triggerElement(node) {
            triggerElement = node;
        },
        get clearElement() {
            return clearElement;
        },
        set clearElement(node) {
            clearElement = node;
        },
        get chipsElement() {
            return chipsElement;
        },
        set chipsElement(node) {
            chipsElement = node;
        },
        get listElement() {
            return listElement;
        },
        set listElement(node) {
            listElement = node;
        },
        get popupElement() {
            return popupElement;
        },
        set popupElement(node) {
            popupElement = node;
        },
        get inputInsidePopup() {
            return inputInsidePopup;
        },
        set inputInsidePopup(inside) {
            inputInsidePopup = inside;
        },
        get pointerDownItem() {
            return pointerDownItem;
        },
        set pointerDownItem(node) {
            pointerDownItem = node;
        },
        setOpen,
        setInputValue,
        setValue,
        select,
        isSelected,
        highlight,
        navigate,
        label,
        register,
        onPopupUnmount,
    });
</script>

{@render children?.()}
<input
    id={!multiple && name ? undefined : `${rootId}-hidden-input`}
    name={multiple ? undefined : name}
    {form}
    {disabled}
    required={required && !hasSelectedValue}
    readonly={readOnly}
    value={serializedValue}
    tabindex="-1"
    aria-hidden="true"
    style={VISUALLY_HIDDEN}
    onfocus={focusControl}
/>
{#if multiple && name && Array.isArray(value)}
    {#each value as selected (stringifyAsValue(selected, itemToStringValue))}
        <input type="hidden" {form} {name} {disabled} value={stringifyAsValue(selected, itemToStringValue)} />
    {/each}
{/if}
