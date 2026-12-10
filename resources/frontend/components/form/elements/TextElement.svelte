<!--
@component
TextElement — a one-line text field: text, email, url, tel or search. `prefix` / `suffix` (text or an icon name)
sit inside the field; `maxlength` with `counter` shows the characters left.

```svelte
<TextElement name="email" type="email" label={t('operator.fields.email')} span="half" required />
<TextElement name="website" type="url" prefix="https://" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { ElementProps } from '../types';

    import { useField } from '../core/useField.svelte';
    import FormField from '../FormField.svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupInput, InputGroupText } from '@/frontend/components/ui/input-group';

    /**
     * define types
     */
    interface Props extends ElementProps {
        type?: 'text' | 'email' | 'url' | 'tel' | 'search';
        placeholder?: string;
        autocomplete?: AutoFill;
        maxlength?: number;
        /** show `used / maxlength` under the field */
        counter?: boolean;
        /** text, or an icon as `icon:<name>`, inside the field before the value */
        prefix?: string;
        /** text, or an icon as `icon:<name>`, inside the field after the value */
        suffix?: string;
        readonly?: boolean;
        autofocus?: boolean;
    }

    /**
     * define props
     */
    let {
        name,
        label,
        description,
        info,
        span,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        type = 'text',
        placeholder,
        autocomplete,
        maxlength,
        counter = false,
        prefix,
        suffix,
        readonly = false,
        autofocus = false,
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
    const hint = $derived(counter && maxlength ? `${text.length} / ${maxlength}` : description);

    /**
     * `icon:<name>` as an icon name, else null
     */
    function iconOf(addon: string): IconName | null {
        return addon.startsWith('icon:') ? (addon.slice(5) as IconName) : null;
    }

    /**
     * focus the control once mounted
     */
    function focusOnMount(node: HTMLElement) {
        if (autofocus) node.focus();
    }
</script>

{#snippet addon(content: string, align: 'inline-start' | 'inline-end')}
    <InputGroupAddon {align}>
        {#if iconOf(content)}
            <Icon name={iconOf(content) as IconName} />
        {:else}
            <InputGroupText>{content}</InputGroupText>
        {/if}
    </InputGroupAddon>
{/snippet}

<FormField {label} labelFor={field.id} description={hint} {info} error={field.error} {span} {horizontal} {required} {showIf} class={className}>
    <InputGroup class="form-text" data-disabled={field.disabled ? '' : undefined}>
        {#if prefix}{@render addon(prefix, 'inline-start')}{/if}
        <InputGroupInput
            {@attach focusOnMount}
            id={field.id}
            name={field.name}
            {type}
            value={text}
            {placeholder}
            {autocomplete}
            {maxlength}
            {readonly}
            {required}
            disabled={field.disabled}
            aria-invalid={field.error ? true : undefined}
            oninput={(event) => (field.value = event.currentTarget.value)}
            onblur={field.blur}
        />
        {#if suffix}{@render addon(suffix, 'inline-end')}{/if}
    </InputGroup>
</FormField>
