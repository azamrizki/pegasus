<!--
@component
ToggleGroupElement — a bar of toggle buttons, one per option. Single (default): the value is the pressed option's
`value`, `''` when none is pressed. `multiple`: the value is the array of the pressed values. An option's
`description` becomes its tooltip. `variant`, `size` and `spacing` go to the ui ToggleGroup.

```svelte
<ToggleGroupElement name="align" label={t('page.fields.align')} options={alignments} variant="outline" />
<ToggleGroupElement name="days" options={weekdays} multiple spacing={1} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ToggleSize, ToggleVariant } from '@/frontend/components/ui/toggle';
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { ToggleGroup, ToggleGroupItem } from '@/frontend/components/ui/toggle-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        options: ChoiceOption[];
        /** press several options; the value becomes an array */
        multiple?: boolean;
        variant?: ToggleVariant;
        size?: ToggleSize;
        /** gap between the buttons in spacing units; 0 joins them into one bar */
        spacing?: number;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        options,
        multiple = false,
        variant,
        size,
        spacing,
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const pressed = $derived(Array.isArray(field.value) ? field.value : []);
    const current = $derived(typeof field.value === 'string' ? field.value : '');

    /**
     * take the pressed value(s) and validate them now: toggle buttons have no blur to wait for
     */
    function change(next: string | string[]) {
        field.value = next;
        field.blur();
    }
</script>

{#snippet items()}
    {#each options as option (option.value)}
        <ToggleGroupItem value={option.value} disabled={option.disabled} title={option.description} aria-invalid={field.error ? true : undefined}>
            {option.label}
        </ToggleGroupItem>
    {/each}
{/snippet}

<FormField {label} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    {#if multiple}
        <ToggleGroup
            type="multiple"
            id={field.id}
            value={pressed}
            onValueChange={change}
            disabled={field.disabled}
            {variant}
            {size}
            {spacing}
            aria-label={label}
            class="form-toggle-group"
        >
            {@render items()}
        </ToggleGroup>
    {:else}
        <ToggleGroup
            type="single"
            id={field.id}
            value={current}
            onValueChange={change}
            disabled={field.disabled}
            {variant}
            {size}
            {spacing}
            aria-label={label}
            class="form-toggle-group"
        >
            {@render items()}
        </ToggleGroup>
    {/if}
</FormField>
