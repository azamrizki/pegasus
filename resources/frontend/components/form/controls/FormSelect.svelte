<!--
@component
FormSelect — a dropdown for forms and filter panels, built on the ui Select (never the browser's own list). Takes the
options as data; `emptyLabel` adds a first option with the value `''` ("All", "None"). Inside an Inertia `<Form>`
`name` submits the value; in a filter panel bind `value` to `table.filters.<key>`.

```svelte
<FormSelect id="{id}-active" bind:value={table.filters.active} emptyLabel={t('common.placeholderAll')} options={[
    { value: '1', label: t('common.active') },
    { value: '0', label: t('common.inactive') },
]} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ClassValue } from 'svelte/elements';
    import type { FormSelectOption } from '@/frontend/types/components/form';

    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/form/controls/select';

    /**
     * define types
     *
     * `value` also takes the number / boolean / null of a table filter; the select itself works on strings.
     */
    interface Props {
        value?: string | number | boolean | null;
        options: FormSelectOption[];
        /** label of a first option with the value `''` */
        emptyLabel?: string;
        /** text while nothing is chosen; defaults to `emptyLabel` */
        placeholder?: string;
        id?: string;
        name?: string;
        size?: 'sm' | 'default';
        disabled?: boolean;
        required?: boolean;
        invalid?: boolean;
        'aria-label'?: string;
        class?: ClassValue;
        onValueChange?: (value: string) => void;
    }

    /**
     * define props
     */
    let {
        value = $bindable(''),
        options,
        emptyLabel,
        placeholder,
        id,
        name,
        size = 'default',
        disabled = false,
        required,
        invalid = false,
        'aria-label': ariaLabel,
        class: className,
        onValueChange,
    }: Props = $props();

    /**
     * define variable
     */
    const current = $derived(value === null || value === undefined ? '' : String(value));

    /**
     * take the chosen value and tell the caller
     */
    function change(next: string) {
        value = next;
        onValueChange?.(next);
    }
</script>

<Select value={current} onValueChange={change} {name} {disabled} {required}>
    <SelectTrigger {id} {size} class={['form-select', className]} aria-invalid={invalid || undefined} aria-label={ariaLabel}>
        <SelectValue placeholder={placeholder ?? emptyLabel} />
    </SelectTrigger>
    <SelectContent>
        {#if emptyLabel !== undefined}
            <SelectItem value="">{emptyLabel}</SelectItem>
        {/if}
        {#each options as option (option.value)}
            <SelectItem value={option.value}>{option.label}</SelectItem>
        {/each}
    </SelectContent>
</Select>
