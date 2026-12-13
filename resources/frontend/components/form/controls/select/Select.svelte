<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { Direction } from '@/frontend/components/ui/direction';
    import type { SelectItemRecord, SelectUserSelection } from '@/frontend/lib/form/controls/select/context';

    import { untrack } from 'svelte';
    import { useDirection } from '@/frontend/components/ui/direction';
    import { usePopper } from '@/frontend/lib/core/composables/usePopper.svelte';

    import { setSelectContext } from '@/frontend/lib/form/controls/select/context';
    import { shouldShowPlaceholder } from '@/frontend/lib/form/controls/select/typeahead';

    /**
     * define types
     *
     * Like Radix's Select.Root, the root renders no element of its own, only the hidden native <select>
     * (Radix's BubbleSelect) after its children when the trigger sits in a form, so forms see the value.
     */
    interface Props {
        value?: string;
        defaultValue?: string;
        onValueChange?: (value: string) => void;
        open?: boolean;
        defaultOpen?: boolean;
        onOpenChange?: (open: boolean) => void;
        dir?: Direction;
        name?: string;
        autoComplete?: AutoFill;
        disabled?: boolean;
        required?: boolean;
        form?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let {
        defaultValue,
        value = $bindable(defaultValue),
        onValueChange,
        defaultOpen = false,
        open = $bindable(defaultOpen),
        onOpenChange,
        dir,
        name,
        autoComplete,
        disabled = false,
        required,
        form,
        children,
    }: Props = $props();

    /**
     * define initialization
     */
    const popper = usePopper();
    const direction = useDirection();

    /**
     * define variable
     *
     * `bubble` bookkeeping mirrors Radix's refs: each user selection notifies the form once.
     */
    const contentId = $props.id();
    const initialValue = untrack(() => value);
    let trigger = $state.raw<HTMLElement | null>(null);
    let valueNode = $state.raw<HTMLElement | null>(null);
    let records = $state.raw<SelectItemRecord[]>([]);
    let userSelection = $state.raw<SelectUserSelection | null>(null);
    let bubble = $state.raw<HTMLSelectElement | null>(null);
    let prevBubbleValue = untrack(() => value ?? '');
    let handledUserSelection: SelectUserSelection | null = null;
    let isDispatchingUserSelection = false;

    const isFormControl = $derived(trigger ? !!form || !!trigger.closest('form') : true);
    const hasEmptyValueOption = $derived(records.some((item) => item.value === ''));
    const nativeValue = $derived(value ?? '');

    /**
     * define injection
     */
    const context = setSelectContext({
        get open() {
            return open;
        },
        get value() {
            return value;
        },
        get disabled() {
            return disabled;
        },
        get required() {
            return required;
        },
        get dir() {
            return dir ?? direction.current;
        },
        contentId,
        popper,
        get items() {
            return records;
        },
        get trigger() {
            return trigger;
        },
        set trigger(node) {
            trigger = node;
        },
        get valueNode() {
            return valueNode;
        },
        set valueNode(node) {
            valueNode = node;
        },
        triggerPointerDownPos: null,
        hasConsumerStoppedPropagation: false,
        setOpen,
        setValue,
        onUserSelect: (next) => {
            userSelection = { value: next, hasConsumerStoppedPropagation: context.hasConsumerStoppedPropagation };
            setValue(next);
        },
        register: (record) => {
            untrack(() => (records = [...records, record].sort(byDocumentPosition)));
            return () => untrack(() => (records = records.filter((item) => item !== record)));
        },
    });

    /**
     * define effect
     *
     * The hidden <select> is a DOM side effect of the value (Radix's BubbleSelect effect): sync it and
     * dispatch `change`, which bubbles to the form only for user selections. The options themselves carry
     * `selected`: this effect can run before the {#each} below re-creates them (items move between the
     * detached copy and the open list), and a re-created option list falls back to its first option.
     */
    $effect(() => {
        const node = bubble;
        const next = value ?? '';
        const selection = userSelection;
        if (node) untrack(() => syncBubble(node, next, selection));
    });

    /**
     * a form reset puts the value back to the initial one
     */
    $effect(() => {
        const node = trigger;
        const associated = form ? node?.ownerDocument.getElementById(form) : (node as HTMLButtonElement | null)?.form;
        if (!(associated instanceof HTMLFormElement)) return;
        const reset = () => setValue(initialValue ?? '');
        associated.addEventListener('reset', reset);
        return () => associated.removeEventListener('reset', reset);
    });

    /**
     * open/close and tell the consumer
     */
    function setOpen(next: boolean) {
        if (next === open) return;
        open = next;
        onOpenChange?.(next);
    }

    /**
     * change the value and tell the consumer
     */
    function setValue(next: string) {
        if (next === value) return;
        value = next;
        onValueChange?.(next);
    }

    /**
     * sort item records in document order (Radix's collection order)
     */
    function byDocumentPosition(a: SelectItemRecord, b: SelectItemRecord): number {
        return a.node.compareDocumentPosition(b.node) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
    }

    /**
     * set the native select's value and notify the form, as Radix's SelectBubbleInput does
     */
    function syncBubble(node: HTMLSelectElement, next: string, selection: SelectUserSelection | null) {
        const setNativeValue = Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value')?.set;
        const isNewUserSelection = selection !== null && selection !== handledUserSelection;
        handledUserSelection = selection;
        const valueChanged = prevBubbleValue !== next;
        prevBubbleValue = next;
        if (!setNativeValue) return;
        if (isNewUserSelection && !valueChanged && selection.value !== next && !selection.hasConsumerStoppedPropagation) {
            /** a controlled parent hasn't applied the selection yet: notify the form of it now */
            isDispatchingUserSelection = true;
            try {
                setNativeValue.call(node, selection.value);
                node.dispatchEvent(new Event('change', { bubbles: true }));
            } finally {
                isDispatchingUserSelection = false;
                setNativeValue.call(node, next);
            }
            return;
        }
        if (valueChanged) {
            const bubbles = isNewUserSelection && !selection.hasConsumerStoppedPropagation;
            setNativeValue.call(node, next);
            node.dispatchEvent(new Event('change', { bubbles }));
        }
    }

    /**
     * autofill changed the native select: take its value
     */
    function handleBubbleChange(event: Event & { currentTarget: EventTarget & HTMLSelectElement }) {
        if (!isDispatchingUserSelection) setValue(event.currentTarget.value);
    }
</script>

{@render children?.()}
{#if isFormControl}
    <select
        bind:this={bubble}
        aria-hidden="true"
        {required}
        tabindex="-1"
        {name}
        autocomplete={autoComplete}
        {disabled}
        {form}
        onchange={handleBubbleChange}
        style="position: absolute; border: 0px; width: 1px; height: 1px; padding: 0px; margin: -1px; overflow: hidden; clip: rect(0px, 0px, 0px, 0px); white-space: nowrap; overflow-wrap: normal;"
    >
        {#if shouldShowPlaceholder(value) && !hasEmptyValueOption}
            <option value=""></option>
        {/if}
        {#each records as item (item.value)}
            <option value={item.value} disabled={item.disabled} selected={item.value === nativeValue}>{item.textContent}</option>
        {/each}
    </select>
{/if}
