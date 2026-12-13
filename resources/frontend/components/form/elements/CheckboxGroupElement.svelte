<!--
@component
CheckboxGroupElement — several choices out of a list: one checkbox per option. The value is the array of the checked
options' values, in the order they were checked. `layout` lays the options out in a column (default), a wrapping row,
or as bordered cards that show the label with its description; `itemColumns` (1-4) splits the column and card layouts
into a grid on md+. Options with a `group` are listed under that heading. `searchable` puts the options in a
scrolling box with a search input (long lists: recipients, permissions); options hidden by the search keep their
checked state.

```svelte
<CheckboxGroupElement name="channels" label={t('notification.fields.channels')} options={channels} layout="cards" itemColumns={2} />
<CheckboxGroupElement name="operators" label={t('notifications.fields.operators')} options={operators} searchable itemColumns={3} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { toIdFragment } from '@/frontend/lib/form/core/path';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Checkbox } from '@/frontend/components/form/controls/checkbox';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/form/controls/input';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        options: ChoiceOption[];
        layout?: 'column' | 'row' | 'cards';
        /** grid columns of the column and card layouts on md+ */
        itemColumns?: 1 | 2 | 3 | 4;
        /** a search input over the options, which scroll in a bordered box */
        searchable?: boolean;
        /** placeholder of the search input; `form.search` by default */
        searchPlaceholder?: string;
        /** shown when the search matches nothing; `form.noResults` by default */
        emptyText?: string;
    }

    interface OptionGroup {
        heading: string | undefined;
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
        layout = 'column',
        itemColumns = 1,
        searchable = false,
        searchPlaceholder,
        emptyText,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    let search = $state('');
    const selected = $derived(Array.isArray(field.value) ? field.value : []);
    const query = $derived(search.trim().toLocaleLowerCase());
    const groups = $derived(groupOptions(options));
    const matches = $derived(options.filter(visible).length);

    /**
     * the options under their `group` heading, in the order the groups first appear
     */
    function groupOptions(list: ChoiceOption[]): OptionGroup[] {
        const byHeading = new Map<string | undefined, ChoiceOption[]>();
        for (const option of list) byHeading.set(option.group, [...(byHeading.get(option.group) ?? []), option]);
        return [...byHeading].map(([heading, members]) => ({ heading, options: members }));
    }

    /**
     * whether an option passes the search (its label, value or group)
     */
    function visible(option: ChoiceOption): boolean {
        if (!query) return true;
        return [option.label, option.value, option.group ?? ''].some((text) => text.toLocaleLowerCase().includes(query));
    }

    /**
     * Enter in the search input filters only: it must not submit the form
     */
    function keepFormOpen(event: KeyboardEvent) {
        if (event.key === 'Enter') event.preventDefault();
    }

    /**
     * check or uncheck one option and validate the list now: checkboxes have no blur to wait for
     */
    function toggle(value: string, checked: boolean) {
        const others = selected.filter((item) => item !== value);
        field.value = checked ? [...others, value] : others;
        field.blur();
    }
</script>

{#snippet choice(option: ChoiceOption)}
    {@const optionId = `${field.id}-${toIdFragment(option.value)}`}
    <label for={optionId} class="form-choice" hidden={!visible(option)} data-disabled={field.disabled || option.disabled ? '' : undefined}>
        <Checkbox
            id={optionId}
            value={option.value}
            checked={selected.includes(option.value)}
            onCheckedChange={(checked) => toggle(option.value, checked === true)}
            disabled={field.disabled || option.disabled}
            aria-invalid={field.error ? true : undefined}
        />
        <span class="form-choice-text">
            <span class="form-choice-label">{option.label}</span>
            {#if option.description}<span class="form-choice-description">{option.description}</span>{/if}
        </span>
    </label>
{/snippet}

<FormField {label} {description} {info} error={field.error} {columns} {horizontal} {required} {showIf} class={className}>
    <div class="form-choices-box" data-searchable={searchable ? '' : undefined} data-invalid={field.error ? '' : undefined}>
        {#if searchable}
            <div class="form-choices-search">
                <Icon name="search" class="form-choices-search-icon" />
                <Input
                    type="search"
                    bind:value={search}
                    onkeydown={keepFormOpen}
                    placeholder={searchPlaceholder ?? t('form.search')}
                    aria-label={searchPlaceholder ?? t('form.search')}
                    disabled={field.disabled}
                />
            </div>
        {/if}
        <div id={field.id} role="group" aria-label={label} class="form-choices" data-layout={layout} data-columns={layout === 'row' ? undefined : itemColumns}>
            {#each groups as group (group.heading ?? '')}
                {#if group.heading !== undefined}
                    <span class="form-choices-heading" hidden={!group.options.some(visible)}>{group.heading}</span>
                {/if}
                {#each group.options as option (option.value)}
                    {@render choice(option)}
                {/each}
            {/each}
        </div>
        {#if searchable && matches === 0}
            <p class="form-choices-empty">{emptyText ?? t('form.noResults')}</p>
        {/if}
    </div>
</FormField>
