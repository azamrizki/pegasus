<!--
@component
TagsElement — free-text tags as chips: type a tag and press Enter or a separator (a comma by default; `separators`
changes them, `[',', ' ', ';']` for IP lists) or leave the field to add it; pasting `a, b, c` adds each. Tags are trimmed (and lowercased with `lowercase`), duplicates and blanks are skipped, `max`
caps the count; Backspace in the empty input removes the last chip. `suggestions` are offered in a list while
typing. The value is the tags (a string array).

```svelte
<TagsElement name="keywords" label={t('post.fields.keywords')} lowercase max={10} suggestions={['laravel', 'svelte']} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Combobox, ComboboxChip, ComboboxChips, ComboboxChipsInput, ComboboxContent, ComboboxItem, ComboboxList } from '@/frontend/components/form/controls/combobox';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** tags offered in a list while typing */
        suggestions?: string[];
        /** text of the input while there is no tag */
        placeholder?: string;
        /** the most tags allowed */
        max?: number;
        /** store every tag in lower case */
        lowercase?: boolean;
        /** keys that end a tag (besides Enter); a pasted text is split on them and on new lines */
        separators?: string[];
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, suggestions = [], placeholder, max, lowercase = false, separators = [','] }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     *
     * The list opens only while a suggestion matches the typed text, so a new tag never shows an empty list.
     */
    let draft = $state('');
    let open = $state(false);
    let chipsBox = $state<HTMLDivElement | null>(null);
    const tags = $derived(Array.isArray(field.value) ? field.value : []);
    const full = $derived(max !== undefined && tags.length >= max);
    const matching = $derived.by(() => {
        const query = normalize(draft).toLocaleLowerCase();
        return query ? suggestions.filter((suggestion) => suggestion.toLocaleLowerCase().includes(query)) : suggestions;
    });

    /**
     * a tag as stored: trimmed, and lowercased with `lowercase`
     */
    function normalize(text: string): string {
        const trimmed = text.trim();
        return lowercase ? trimmed.toLocaleLowerCase() : trimmed;
    }

    /**
     * the tags normalized, without blanks and duplicates, within `max`
     */
    function clean(list: string[]): string[] {
        const unique = [...new Set(list.map(normalize).filter((tag) => tag !== ''))];
        return max === undefined ? unique : unique.slice(0, max);
    }

    /**
     * write the tags when they changed and validate them; tells whether they changed
     */
    function store(next: string[]): boolean {
        if (next.length === tags.length && next.every((tag, index) => tag === tags[index])) return false;
        field.value = next;
        field.blur();
        return true;
    }

    /**
     * add the typed tags (comma or line separated) and empty the input; tells whether a tag was added
     */
    function commit(): boolean {
        const entries = [...separators, '\n'].reduce<string[]>((parts, separator) => parts.flatMap((part) => part.split(separator)), [draft]);
        draft = '';
        return store(clean([...tags, ...entries]));
    }

    /**
     * a chip was removed or a suggestion toggled
     */
    function choose(next: unknown) {
        const list = Array.isArray(next) ? next.filter((entry): entry is string => typeof entry === 'string') : [];
        store(clean(list));
    }

    /**
     * Enter (unless a suggestion is highlighted) or a comma adds the tag; Escape on a closed list only empties the
     * input, instead of clearing every tag as a closed combobox would
     */
    function handleKeydown(event: KeyboardEvent & { currentTarget: EventTarget & HTMLInputElement }) {
        if (event.isComposing) return;
        if (event.key === 'Escape' && !open) {
            event.preventDefault();
            draft = '';
            return;
        }
        const highlighted = event.currentTarget.hasAttribute('aria-activedescendant');
        if (separators.includes(event.key) || (event.key === 'Enter' && !highlighted && draft.trim() !== '')) {
            event.preventDefault();
            commit();
        }
    }

    /**
     * leaving the field adds the typed tag and validates (once)
     */
    function handleBlur() {
        if (!commit()) field.blur();
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <Combobox
        multiple
        id={field.id}
        items={suggestions}
        bind:value={() => tags, choose}
        bind:inputValue={draft}
        bind:open={() => open && matching.length > 0, (next) => (open = next)}
        disabled={field.disabled}
    >
        <ComboboxChips bind:ref={chipsBox} class="form-chips">
            {#each tags as tag (tag)}
                <ComboboxChip>{tag}</ComboboxChip>
            {/each}
            <ComboboxChipsInput placeholder={tags.length ? undefined : placeholder} readonly={full} aria-invalid={field.error ? true : undefined} onkeydown={handleKeydown} onblur={handleBlur} />
        </ComboboxChips>
        {#if suggestions.length}
            <ComboboxContent anchor={chipsBox}>
                <ComboboxList>
                    {#snippet children(item)}
                        {@const suggestion = String(item)}
                        <ComboboxItem value={suggestion} disabled={full && !tags.includes(suggestion)}>{suggestion}</ComboboxItem>
                    {/snippet}
                </ComboboxList>
            </ComboboxContent>
        {/if}
    </Combobox>
</FormField>
