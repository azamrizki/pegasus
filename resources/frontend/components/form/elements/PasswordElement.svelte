<!--
@component
PasswordElement — a password field with an eye button that shows or hides the value. `autocomplete` is
`current-password` by default; use `new-password` on forms that set one. `maxlength` with `counter` shows the
characters used.

```svelte
<PasswordElement name="password" label={t('operator.fields.password')} autocomplete="new-password" required />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';
    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Icon } from '@/frontend/components/ui/icon';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/form/controls/input-group';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        placeholder?: string;
        autocomplete?: AutoFill;
        maxlength?: number;
        /** show `used / maxlength` under the field */
        counter?: boolean;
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
        columns,
        horizontal,
        required,
        disabled = false,
        showIf,
        class: className,
        placeholder,
        autocomplete = 'current-password',
        maxlength,
        counter = false,
        readonly = false,
        autofocus = false,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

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
    let revealed = $state(false);
    const text = $derived(field.value ?? '');
    const hint = $derived(counter && maxlength ? `${text.length} / ${maxlength}` : description);
    const toggleLabel = $derived(revealed ? t('form.hidePassword') : t('form.showPassword'));

    /**
     * focus the control once mounted
     */
    function focusOnMount(node: HTMLElement) {
        if (autofocus) node.focus();
    }
</script>

<FormField {label} labelFor={field.id} description={hint} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <InputGroup class="form-text" data-disabled={field.disabled ? '' : undefined}>
        <InputGroupInput
            {@attach focusOnMount}
            id={field.id}
            name={field.name}
            type={revealed ? 'text' : 'password'}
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
        <InputGroupAddon align="inline-end">
            <InputGroupButton
                size="icon-xs"
                disabled={field.disabled}
                aria-label={toggleLabel}
                title={toggleLabel}
                aria-pressed={revealed}
                aria-controls={field.id}
                onclick={() => (revealed = !revealed)}
            >
                <Icon name={revealed ? 'tabler:eye-off' : 'tabler:eye'} />
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
</FormField>
