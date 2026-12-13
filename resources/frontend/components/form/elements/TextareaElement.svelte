<!--
@component
TextareaElement — a multi-line text field that grows with its content (`field-sizing: content`); `rows` sets the
height it starts from. `maxlength` with `counter` shows the characters used.

```svelte
<TextareaElement name="notes" label={t('order.fields.notes')} rows={4} maxlength={500} counter />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Textarea } from '@/frontend/components/form/controls/textarea';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        placeholder?: string;
        /** lines of the empty field; it grows past them as text is typed */
        rows?: number;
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
        rows = 3,
        maxlength,
        counter = false,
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
     * focus the control once mounted
     */
    function focusOnMount(node: HTMLElement) {
        if (autofocus) node.focus();
    }
</script>

<FormField {label} labelFor={field.id} description={hint} {info} error={field.error} {columns} {horizontal} {required} {showIf} class={className}>
    <Textarea
        {@attach focusOnMount}
        id={field.id}
        name={field.name}
        value={text}
        {rows}
        {placeholder}
        {maxlength}
        {readonly}
        {required}
        disabled={field.disabled}
        aria-invalid={field.error ? true : undefined}
        class="form-textarea"
        style="--rows: {rows}"
        oninput={(event) => (field.value = event.currentTarget.value)}
        onblur={field.blur}
    />
</FormField>
