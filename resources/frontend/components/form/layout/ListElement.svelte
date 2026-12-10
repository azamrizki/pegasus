<!--
@component
ListElement — a repeater over an array of the form data: renders `item` once per row, and the elements inside a row
bind to `<name>.<index>.<field>` on the 12-column grid. Rows can be added (`newItem`, up to `max`), removed (down to
`min`) and, with `sortable`, moved with the arrow buttons or dragged by the handle; each row keeps a stable key, so
moving rows never mixes their input state, and the errors of the rows follow them. The list's own error (`items`:
"at least one") shows under the rows; with Precognition the list is validated after every add and remove.

`newItem` must return the same value on the server and in the browser (no ids from `Math.random()`): `initial` rows
are created during the render when the list is empty.

```svelte
<ListElement name="contacts" label={t('operator.fields.contacts')} newItem={() => ({ type: 'email', value: '' })} min={1} max={5} sortable initial={1}>
    {#snippet item({ index })}
        <SelectElement name="type" options={types} />
        <TextElement name="value" label={t('operator.fields.contact', { number: index + 1 })} />
    {/snippet}
</ListElement>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ElementColumns } from '../core/columns';

    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { columnsLayout } from '../core/columns';
    import { getFormContext, getNamePrefix } from '../core/context.svelte';
    import { joinName, setPath } from '../core/path';

    import { Button } from '@/frontend/components/ui/button';
    import { FieldError } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import NamePrefix from './NamePrefix.svelte';

    /**
     * define types
     */
    interface ItemProps {
        /** the position of the row */
        index: number;
        /** the full dot path of the row (`contacts.2`) */
        name: string;
        /** take the row out of the list */
        remove: () => void;
    }

    interface Props {
        /** the array key, relative to an outer ObjectElement or ListElement row */
        name: string;
        label?: string;
        description?: string;
        /** Vueform columns of the block in the form grid (the container part); the whole row by default */
        columns?: ElementColumns;
        /** marks the label with `*`; the server still decides */
        required?: boolean;
        /** the value of a new row; `{}` by default */
        newItem?: () => unknown;
        /** rows that cannot be removed */
        min?: number;
        /** rows that can be added at most */
        max?: number;
        /** rows created when the list is empty */
        initial?: number;
        /** move rows with the arrow buttons and the drag handle */
        sortable?: boolean;
        addLabel?: string;
        /** the text of an empty list; `form.list.empty` by default */
        emptyText?: string;
        disabled?: boolean;
        class?: string;
        item: Snippet<[ItemProps]>;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        columns,
        required = false,
        newItem = () => ({}),
        min = 0,
        max,
        initial = 0,
        sortable = false,
        addLabel,
        emptyText,
        disabled = false,
        class: className,
        item,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const form = getFormContext();
    const layout = $derived(columnsLayout([form.columns, columns], { auto: false, hasLabel: false, inner: false }));
    const outer = getNamePrefix();

    /**
     * define variable
     *
     * `keys` runs parallel to the array: add, remove and move change both, and rows changed from outside (a reset, a
     * new server value) get fresh keys when the length differs. It is plain, not state: only `items` drives the render.
     */
    const id = $props.id();
    const fullName = $derived(joinName(outer?.(), name));
    let nextKey = 0;
    const keys: number[] = [];

    untrack(() => {
        const current = form.value(fullName);
        const empty = current === null || current === undefined || (Array.isArray(current) && current.length === 0);
        if (empty) write(Array.from({ length: initial }, () => newItem()));
    });

    const items = $derived.by(() => {
        const value = form.value(fullName);
        return Array.isArray(value) ? (value as unknown[]) : [];
    });
    const rows = $derived(syncKeys(items.length));
    const error = $derived((form.form.errors as Record<string, string | undefined>)[fullName]);
    const busy = $derived(disabled || form.disabled);
    const canAdd = $derived(!busy && (max === undefined || items.length < max));
    const canRemove = $derived(!busy && items.length > min);
    let dragging = $state<number | null>(null);


    /**
     * one key per row: new rows get a fresh key, dropped rows lose theirs
     */
    function syncKeys(length: number): number[] {
        while (keys.length < length) keys.push(nextKey++);
        keys.length = length;
        return [...keys];
    }

    /**
     * replace the array in the form data
     */
    function write(next: unknown[]) {
        setPath(form.form as unknown as Record<string, unknown>, fullName, next);
    }

    /**
     * Rows moved or went away: their errors (`contacts.2.value`) follow them to the new index, or go with them.
     */
    function remapErrors(map: (index: number) => number | null) {
        const errors = form.form.errors as Record<string, string | undefined>;
        const prefix = `${fullName}.`;
        if (!Object.keys(errors).some((key) => key.startsWith(prefix))) return;

        const next: Record<string, string> = {};
        for (const [key, message] of Object.entries(errors)) {
            if (!message) continue;
            const [head, ...rest] = key.startsWith(prefix) ? key.slice(prefix.length).split('.') : [];
            if (head === undefined || !/^\d+$/.test(head)) {
                next[key] = message;
                continue;
            }
            const index = map(Number(head));
            if (index !== null) next[[fullName, index, ...rest].join('.')] = message;
        }
        form.form.clearErrors();
        form.form.setError(next as never);
    }

    /**
     * append a row
     */
    function add() {
        if (!canAdd) return;
        keys.push(nextKey++);
        write([...items, newItem()]);
        form.validate(fullName);
    }

    /**
     * take a row out
     */
    function remove(index: number) {
        if (!canRemove) return;
        keys.splice(index, 1);
        write(items.filter((_, position) => position !== index));
        remapErrors((position) => (position === index ? null : position > index ? position - 1 : position));
        form.validate(fullName);
    }

    /**
     * move a row to another position
     */
    function move(from: number, to: number) {
        if (busy || from === to || to < 0 || to >= items.length) return;
        const next = [...items];
        next.splice(to, 0, ...next.splice(from, 1));
        keys.splice(to, 0, ...keys.splice(from, 1));
        write(next);
        remapErrors((position) => {
            if (position === from) return to;
            if (from < to && position > from && position <= to) return position - 1;
            if (from > to && position >= to && position < from) return position + 1;
            return position;
        });
    }

    /**
     * start dragging a row by its handle; the whole row is the drag image
     */
    function handleDragStart(event: DragEvent & { currentTarget: EventTarget & HTMLElement }, index: number) {
        dragging = index;
        if (!event.dataTransfer) return;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(index));
        const row = event.currentTarget.closest('.form-list-row');
        if (row instanceof HTMLElement) event.dataTransfer.setDragImage(row, 16, 16);
    }

    /**
     * a row of this list may drop here
     */
    function handleDragOver(event: DragEvent) {
        if (dragging === null) return;
        event.preventDefault();
        if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';
    }

    /**
     * drop the dragged row at this position
     */
    function handleDrop(event: DragEvent, index: number) {
        if (dragging === null) return;
        event.preventDefault();
        move(dragging, index);
        dragging = null;
    }
</script>

<section class={['form-list', className]} data-col={layout.tokens || undefined}
    style={layout.style || undefined} data-invalid={error ? '' : undefined} aria-labelledby={label ? `${id}-label` : undefined}>
    {#if label || description}
        <header class="form-list-header">
            {#if label}
                <h3 id="{id}-label" class="form-list-title">
                    {label}{#if required}<span class="form-field-required" aria-hidden="true">*</span>{/if}
                </h3>
            {/if}
            {#if description}<p class="form-list-description">{description}</p>{/if}
        </header>
    {/if}

    {#if rows.length > 0}
        <ol class="form-list-rows">
            {#each rows as key, index (key)}
                <li class="form-list-row" data-sortable={sortable ? '' : undefined} data-dragging={dragging === index ? '' : undefined} ondragover={handleDragOver} ondrop={(event) => handleDrop(event, index)}>
                    {#if sortable}
                        <span
                            class="form-list-handle"
                            draggable={!busy}
                            title={t('form.list.drag')}
                            aria-hidden="true"
                            ondragstart={(event) => handleDragStart(event, index)}
                            ondragend={() => (dragging = null)}
                        >
                            <Icon name="grip-vertical" />
                        </span>
                    {/if}
                    <div class="form-list-row-body">
                        <NamePrefix prefix={`${fullName}.${index}`}>
                            {@render item({ index, name: `${fullName}.${index}`, remove: () => remove(index) })}
                        </NamePrefix>
                    </div>
                    <div class="form-list-row-actions">
                        {#if sortable}
                            <Button type="button" size="icon-sm" variant="ghost" aria-label={t('form.list.moveUp')} title={t('form.list.moveUp')} disabled={busy || index === 0} onclick={() => move(index, index - 1)}>
                                <Icon name="chevron-up" />
                            </Button>
                            <Button
                                type="button"
                                size="icon-sm"
                                variant="ghost"
                                aria-label={t('form.list.moveDown')}
                                title={t('form.list.moveDown')}
                                disabled={busy || index === rows.length - 1}
                                onclick={() => move(index, index + 1)}
                            >
                                <Icon name="chevron-down" />
                            </Button>
                        {/if}
                        <Button type="button" size="icon-sm" variant="ghost" class="form-list-remove" aria-label={t('form.list.remove')} title={t('form.list.remove')} disabled={!canRemove} onclick={() => remove(index)}>
                            <Icon name="trash-2" />
                        </Button>
                    </div>
                </li>
            {/each}
        </ol>
    {:else}
        <p class="form-list-empty">{emptyText ?? t('form.list.empty')}</p>
    {/if}

    <FieldError errors={[{ message: error }]} />

    <div class="form-list-footer">
        <Button type="button" variant="outline" size="sm" disabled={!canAdd} onclick={add}>
            <Icon name="plus" />
            {addLabel ?? t('form.list.add')}
        </Button>
    </div>
</section>
