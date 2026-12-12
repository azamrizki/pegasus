<!--
@component
SwitchElement — an on/off setting: a switch with its label beside it and the description under the label. The value
is `true` or `false`; anything else shows off. The label always sits beside the switch, so `horizontal` changes nothing
here.

```svelte
<SwitchElement name="notify_email" label={t('settings.fields.notifyEmail')} description={t('settings.hints.notifyEmail')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import { Switch } from '@/frontend/components/form/controls/switch';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends ElementProps {
        size?: 'sm' | 'default';
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, required, disabled = false, showIf, class: className, size = 'default' }: Props = $props();

    /**
     * define injection
     */
    const field = useField<boolean | null>(
        () => name,
        () => disabled,
    );

    /**
     * take the new state and validate it now: a switch has no blur to wait for
     */
    function change(checked: boolean) {
        field.value = checked;
        field.blur();
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto horizontal {required} {showIf} class={className}>
    <Switch
        id={field.id}
        name={field.name}
        {size}
        checked={field.value === true}
        onCheckedChange={change}
        disabled={field.disabled}
        aria-invalid={field.error ? true : undefined}
    />
</FormField>
