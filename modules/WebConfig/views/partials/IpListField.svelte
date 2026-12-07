<!--
@component
IpListField — a list of IP addresses / CIDR ranges edited as chips (shadcn's combobox chips with free-form
entries). Typing an entry and pressing Enter, space, comma or semicolon, or leaving the field, adds it; pasting
several entries at once adds each of them. The list is form state: bind `value` and send it through the form's
`transform`, so an emptied list is still submitted.
-->
<script lang="ts">
    /**
     * define import
     */
    import { Combobox, ComboboxChip, ComboboxChips, ComboboxChipsInput } from '@/frontend/components/ui/combobox';
    import { Field, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';

    /**
     * define types
     */
    interface Props {
        id: string;
        label: string;
        hint: string;
        placeholder: string;
        value?: string[];
        error?: string;
        disabled?: boolean;
    }

    /**
     * define props
     */
    let { id, label, hint, placeholder, value = $bindable([]), error, disabled = false }: Props = $props();

    /**
     * define variable
     *
     * The list never opens: there is nothing to pick from, every entry is typed.
     */
    const SEPARATORS = ['Enter', ' ', ',', ';'];
    let draft = $state('');

    /**
     * add the typed entries that are not on the list yet and empty the input
     */
    function commit() {
        const entries = draft.split(/[\s,;]+/).filter((entry) => entry !== '' && !value.includes(entry));
        draft = '';
        if (entries.length) value = [...value, ...new Set(entries)];
    }

    /**
     * keep the selection in step with chip removal
     */
    function handleValueChange(next: unknown) {
        value = Array.isArray(next) ? next.filter((entry): entry is string => typeof entry === 'string') : [];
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

<Field data-invalid={!!error}>
    <FieldLabel for={id}>{label}</FieldLabel>
    <Combobox
        multiple
        {id}
        {value}
        onValueChange={handleValueChange}
        bind:inputValue={draft}
        bind:open={() => false, () => {}}
        openOnInputClick={false}
        {disabled}
    >
        <ComboboxChips class="web-config-ip-list">
            {#each value as ip (ip)}
                <ComboboxChip>{ip}</ComboboxChip>
            {/each}
            <ComboboxChipsInput {placeholder} aria-invalid={!!error} onkeydown={handleKeydown} onblur={commit} />
        </ComboboxChips>
    </Combobox>
    <FieldDescription>{hint}</FieldDescription>
    <FieldError errors={[{ message: error }]} />
</Field>
