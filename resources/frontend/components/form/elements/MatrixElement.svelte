<!--
@component
MatrixElement — Vueform's Matrix: a grid of `rows` × `cols` with one radio choice per row (`type="radio"`, default) or
any number of ticks per row (`type="checkbox"`). The value is keyed by row value: radio →
`Record<row, col | null>`, checkbox → `Record<row, col[]>`; rows never answered are missing until the first pick. Each
row is its own radio group (or checkbox group) named by the row label, each control by its column label; the error of a
row (`name.<row>`, or its items) shows under that row, the error of `name` itself under the field. On a narrow
container the rows stack as cards with the column labels beside the controls. A `disabled` row or column is locked.

```svelte
<MatrixElement name="ratings" label={t('survey.fields.ratings')} rows={questions} cols={[
    { value: '1', label: t('survey.scale.poor') },
    { value: '2', label: t('survey.scale.fair') },
    { value: '3', label: t('survey.scale.good') },
]} required />
<MatrixElement name="schedule" type="checkbox" rows={staff} cols={weekdays} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { getFormContext } from '@/frontend/lib/form/core/context.svelte';
    import { toIdFragment } from '@/frontend/lib/form/core/path';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Checkbox } from '@/frontend/components/form/controls/checkbox';
    import { RadioGroup, RadioGroupItem } from '@/frontend/components/form/controls/radio-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    type MatrixValue = Record<string, string | string[] | null>;

    interface Props extends Omit<ElementProps, 'horizontal'> {
        rows: ChoiceOption[];
        cols: ChoiceOption[];
        /** one choice per row (radio) or several (checkbox) */
        type?: 'radio' | 'checkbox';
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, required, disabled = false, showIf, class: className, rows, cols, type = 'radio' }: Props = $props();

    /**
     * define injection
     */
    const form = getFormContext();
    const field = useField<MatrixValue | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const current = $derived(field.value && typeof field.value === 'object' && !Array.isArray(field.value) ? field.value : {});
    const ownError = $derived(form.errors[field.name]);

    /**
     * the error of one row (`ratings.q1`, or its first item `schedule.q1.0`)
     */
    function rowError(row: string): string | undefined {
        return form.error(`${field.name}.${row}`);
    }

    /**
     * the radio choice of a row, `''` while unanswered
     */
    function choiceOf(row: string): string {
        const value = current[row];
        return typeof value === 'string' ? value : '';
    }

    /**
     * the ticked columns of a row
     */
    function ticksOf(row: string): string[] {
        const value = current[row];
        return Array.isArray(value) ? value : [];
    }

    /**
     * store one row's answer and validate the matrix now: radios and checkboxes have no blur to wait for
     */
    function write(row: string, answer: string | string[]) {
        field.value = { ...current, [row]: answer };
        field.blur();
    }

    /**
     * tick or untick one column of a row, keeping the columns in their order
     */
    function toggle(row: string, col: string, checked: boolean) {
        const ticked = new Set(ticksOf(row));
        if (checked) ticked.add(col);
        else ticked.delete(col);
        write(row, cols.map((option) => option.value).filter((value) => ticked.has(value)));
    }

    /**
     * the id of one cell's control
     */
    function cellId(row: string, col: string): string {
        return `${field.id}-${toIdFragment(row)}-${toIdFragment(col)}`;
    }
</script>

{#snippet rowHead(row: ChoiceOption, headId: string)}
    <div class="form-matrix-row-head">
        <span id={headId} class="form-matrix-row-label">{row.label}</span>
        {#if row.description}<span class="form-matrix-row-description">{row.description}</span>{/if}
        {#if rowError(row.value)}<span class="form-matrix-row-error" role="alert">{rowError(row.value)}</span>{/if}
    </div>
{/snippet}

{#snippet cell(row: ChoiceOption, col: ChoiceOption, locked: boolean)}
    {@const id = cellId(row.value, col.value)}
    <label for={id} class="form-matrix-cell" data-disabled={locked ? '' : undefined}>
        {#if type === 'radio'}
            <RadioGroupItem {id} value={col.value} disabled={locked} aria-invalid={rowError(row.value) ? true : undefined} />
        {:else}
            <Checkbox
                {id}
                value={col.value}
                checked={ticksOf(row.value).includes(col.value)}
                onCheckedChange={(checked) => toggle(row.value, col.value, checked === true)}
                disabled={locked}
                aria-invalid={rowError(row.value) ? true : undefined}
            />
        {/if}
        <span class="form-matrix-cell-label">{col.label}</span>
    </label>
{/snippet}

<FormField {label} {description} {info} error={ownError} {columns} {required} {showIf} class={className}>
    <div class="form-matrix" data-invalid={field.error ? '' : undefined}>
        <div id={field.id} role="group" aria-label={label} class="form-matrix-grid" style:--matrix-cols={cols.length}>
            <div class="form-matrix-head" aria-hidden="true">
                <span class="form-matrix-corner"></span>
                {#each cols as col (col.value)}
                    <span class="form-matrix-col-label">{col.label}</span>
                {/each}
            </div>
            {#each rows as row (row.value)}
                {@const headId = `${field.id}-${toIdFragment(row.value)}-label`}
                {@const rowLocked = field.disabled || !!row.disabled}
                {#if type === 'radio'}
                    <RadioGroup
                        value={choiceOf(row.value)}
                        onValueChange={(next) => write(row.value, next)}
                        name={`${field.name}.${row.value}`}
                        disabled={rowLocked}
                        orientation="horizontal"
                        aria-labelledby={headId}
                        aria-invalid={rowError(row.value) ? true : undefined}
                        class="form-matrix-row"
                        data-invalid={rowError(row.value) ? '' : undefined}
                    >
                        {@render rowHead(row, headId)}
                        {#each cols as col (col.value)}
                            {@render cell(row, col, rowLocked || !!col.disabled)}
                        {/each}
                    </RadioGroup>
                {:else}
                    <div role="group" aria-labelledby={headId} class="form-matrix-row" data-invalid={rowError(row.value) ? '' : undefined}>
                        {@render rowHead(row, headId)}
                        {#each cols as col (col.value)}
                            {@render cell(row, col, rowLocked || !!col.disabled)}
                        {/each}
                    </div>
                {/if}
            {/each}
        </div>
    </div>
</FormField>
