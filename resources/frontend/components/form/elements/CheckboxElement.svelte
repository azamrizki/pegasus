<!--
@component
CheckboxElement — one yes/no choice: a checkbox with its label beside it and the description under the label. The
value is `true` or `false`; anything else shows unchecked. The label always sits beside the box, so `horizontal` changes
nothing here.

```svelte
<CheckboxElement name="is_active" label={t('operator.fields.active')} description={t('operator.hints.active')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { CheckedState } from '@/frontend/components/form/controls/checkbox';
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Checkbox } from '@/frontend/components/form/controls/checkbox';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    type Props = ElementProps;

    /**
     * define props
     */
    let { name, label, description, info, columns, required, disabled = false, showIf, class: className }: Props = $props();

    /**
     * define injection
     */
    const field = useField<boolean | null>(
        () => name,
        () => disabled,
    );

    /**
     * take the new state and validate it now: a checkbox has no blur to wait for
     */
    function change(checked: CheckedState) {
        field.value = checked === true;
        field.blur();
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto horizontal {required} {showIf} class={className}>
    <Checkbox
        id={field.id}
        name={field.name}
        checked={field.value === true}
        onCheckedChange={change}
        disabled={field.disabled}
        aria-invalid={field.error ? true : undefined}
    />
</FormField>
