<!--
@component
SelectElement — a dropdown on the ui Select (never the browser's own list). The value is the chosen option's `value`,
`''` while nothing is chosen. Options with a `group` are listed under that heading, in the order the groups first
appear; `emptyLabel` adds a first option with the value `''` ("None") and is the placeholder unless `placeholder` is
given. A choice validates right away (Precognition), without waiting for blur.

```svelte
<SelectElement name="role" label={t('operator.fields.role')} options={roles} emptyLabel={t('common.none')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Select, SelectContent, SelectGroup, SelectItem, SelectLabel, SelectTrigger, SelectValue } from '@/frontend/components/form/controls/select';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        options: ChoiceOption[];
        /** label of a first option with the value `''` */
        emptyLabel?: string;
        /** text while nothing is chosen; defaults to `emptyLabel` */
        placeholder?: string;
        size?: 'sm' | 'default';
        /** the accessible name when the field shows no label */
        ariaLabel?: string;
    }

    /** the options under one group heading; `group` is '' for the options without one */
    interface OptionSection {
        group: string;
        options: ChoiceOption[];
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
        emptyLabel,
        placeholder,
        size = 'default',
        ariaLabel,
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | number | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const current = $derived(field.value === null || field.value === undefined ? '' : String(field.value));
    const sections = $derived.by(() => {
        const byGroup = new Map<string, OptionSection>();
        for (const option of options) {
            const group = option.group ?? '';
            const section = byGroup.get(group) ?? { group, options: [] };
            section.options.push(option);
            byGroup.set(group, section);
        }
        return [...byGroup.values()];
    });

    /**
     * take the chosen value and validate it now (with Precognition on blur, a select has no blur to wait for)
     */
    function change(next: string) {
        field.value = next;
        field.blur();
    }
</script>

{#snippet item(option: ChoiceOption)}
    <SelectItem value={option.value} disabled={option.disabled}>{option.label}</SelectItem>
{/snippet}

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Select value={current} onValueChange={change} name={field.name} disabled={field.disabled} {required}>
        <SelectTrigger id={field.id} {size} class="form-select-trigger" aria-invalid={field.error ? true : undefined} aria-label={ariaLabel}>
            <SelectValue placeholder={placeholder ?? emptyLabel} />
        </SelectTrigger>
        <SelectContent>
            {#if emptyLabel !== undefined}
                <SelectItem value="">{emptyLabel}</SelectItem>
            {/if}
            {#each sections as section (section.group)}
                {#if section.group}
                    <SelectGroup>
                        <SelectLabel>{section.group}</SelectLabel>
                        {#each section.options as option (option.value)}
                            {@render item(option)}
                        {/each}
                    </SelectGroup>
                {:else}
                    {#each section.options as option (option.value)}
                        {@render item(option)}
                    {/each}
                {/if}
            {/each}
        </SelectContent>
    </Select>
</FormField>
