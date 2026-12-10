<!--
@component
IconField — the icon field of the module form: free text with a live preview of the icon in front of it and the
Tabler icon names offered as suggestions (a datalist, so any other name can still be typed).
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/components/form';
    import type { IconName } from '@/frontend/components/ui/icon';

    import { toIconName } from '@/frontend/utils/icon';

    import { FormField, useField } from '@/frontend/components/form';
    import { Icon } from '@/frontend/components/ui/icon';
    import { icons } from '@/frontend/components/ui/icon/icons';
    import { InputGroup, InputGroupAddon, InputGroupInput } from '@/frontend/components/ui/input-group';

    /**
     * define types
     */
    interface Props extends Pick<ElementProps, 'name' | 'label' | 'description' | 'span'> {
        placeholder?: string;
    }

    /**
     * define props
     */
    let { name, label, description, span, placeholder }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | null>(() => name);

    /**
     * define variable
     */
    const tablerIcons = Object.keys(icons).filter((icon): icon is IconName => icon.startsWith('tabler:'));
    const text = $derived(field.value ?? '');
</script>

<FormField {label} labelFor={field.id} {description} error={field.error} {span}>
    <InputGroup>
        <InputGroupAddon>
            <Icon name={toIconName(text)} />
        </InputGroupAddon>
        <InputGroupInput
            id={field.id}
            name={field.name}
            value={text}
            list="{field.id}-icons"
            {placeholder}
            autocomplete="off"
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            oninput={(event) => (field.value = event.currentTarget.value)}
            onblur={field.blur}
        />
    </InputGroup>
    <datalist id="{field.id}-icons">
        {#each tablerIcons as icon (icon)}
            <option value={icon}></option>
        {/each}
    </datalist>
</FormField>
