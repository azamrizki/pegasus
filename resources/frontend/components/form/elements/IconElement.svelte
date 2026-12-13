<!--
@component
IconElement — an icon name (`tabler:users`) typed with suggestions from the registered icons (components/ui/icon),
previewed beside the input. An unknown or empty name previews `fallback`; `tone` colours the preview (a notification
type, a status). The value is the typed name (a string).

```svelte
<IconElement name="icon" label={t('module.fields.icon')} placeholder="tabler:users" />
<IconElement name="icon" label={t('notifications.fields.icon')} fallback="tabler:alert-triangle" tone="destructive" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { ElementProps } from '@/frontend/types/components/form';

    import { toIconName } from '@/frontend/utils/icon';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { icons } from '@/frontend/lib/ui/icon/icons';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/form/controls/input-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        placeholder?: string;
        /** the preview while the name is empty or unknown */
        fallback?: IconName;
        /** colour of the preview */
        tone?: 'muted' | 'primary' | 'destructive';
        /** offer the registered icons whose name starts with this prefix; `false` offers none */
        suggestions?: string | false;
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
        placeholder,
        fallback = 'tabler:point',
        tone = 'muted',
        suggestions = 'tabler:',
    }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const text = $derived(field.value ?? '');
    const preview = $derived(toIconName(text.trim(), fallback));
    const offered = $derived(suggestions === false ? [] : Object.keys(icons).filter((icon) => icon.startsWith(suggestions)));
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <InputGroup class="form-icon">
        <InputGroupAddon class="form-icon-preview" data-tone={tone}>
            <Icon name={preview} />
        </InputGroupAddon>
        <InputGroupInput
            id={field.id}
            name={field.name}
            value={text}
            list={offered.length ? `${field.id}-icons` : undefined}
            {placeholder}
            autocomplete="off"
            spellcheck={false}
            {required}
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            oninput={(event) => (field.value = event.currentTarget.value)}
            onblur={field.blur}
        />
    </InputGroup>
    {#if offered.length}
        <datalist id="{field.id}-icons">
            {#each offered as icon (icon)}
                <option value={icon}></option>
            {/each}
        </datalist>
    {/if}
</FormField>
