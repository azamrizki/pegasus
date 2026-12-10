<!--
@component
IpListField — a list of IP addresses / CIDR ranges edited as chips (shadcn's combobox chips with free-form
entries). Typing an entry and pressing Enter, space, comma or semicolon, or leaving the field, adds it; pasting
several entries at once adds each of them. Bound to the form field `name` of its AppForm (a list of strings), so an
emptied list is still submitted.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/components/form';

    import { FormField, useField } from '@/frontend/components/form';
    import { Combobox, ComboboxChip, ComboboxChips, ComboboxChipsInput } from '@/frontend/components/ui/combobox';

    /**
     * define types
     */
    interface Props extends Pick<ElementProps, 'name' | 'label' | 'description'> {
        placeholder: string;
    }

    /**
     * define props
     */
    let { name, label, description, placeholder }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string[] | null>(() => name);

    /**
     * define variable
     *
     * The list never opens: there is nothing to pick from, every entry is typed.
     */
    const SEPARATORS = ['Enter', ' ', ',', ';'];
    let draft = $state('');
    const value = $derived(Array.isArray(field.value) ? field.value : []);

    /**
     * add the typed entries that are not on the list yet and empty the input
     */
    function commit() {
        const entries = draft.split(/[\s,;]+/).filter((entry) => entry !== '' && !value.includes(entry));
        draft = '';
        if (entries.length) field.value = [...value, ...new Set(entries)];
        field.blur();
    }

    /**
     * keep the selection in step with chip removal
     */
    function handleValueChange(next: unknown) {
        field.value = Array.isArray(next) ? next.filter((entry): entry is string => typeof entry === 'string') : [];
        field.blur();
    }

    /**
     * a separator key commits the entry (Enter never submits the form from here); Escape only empties the input,
     * instead of clearing the whole list as a closed combobox would
     */
    function handleKeydown(event: KeyboardEvent) {
        if (event.key === 'Escape') {
            event.preventDefault();
            draft = '';
        } else if (SEPARATORS.includes(event.key) && !event.isComposing) {
            event.preventDefault();
            commit();
        }
    }
</script>

<FormField {label} labelFor={field.id} {description} error={field.error}>
    <Combobox
        multiple
        id={field.id}
        {value}
        onValueChange={handleValueChange}
        bind:inputValue={draft}
        bind:open={() => false, () => {}}
        openOnInputClick={false}
        disabled={field.disabled}
    >
        <ComboboxChips class="web-config-ip-list">
            {#each value as ip (ip)}
                <ComboboxChip>{ip}</ComboboxChip>
            {/each}
            <ComboboxChipsInput {placeholder} aria-invalid={field.error ? true : undefined} onkeydown={handleKeydown} onblur={commit} />
        </ComboboxChips>
    </Combobox>
</FormField>
