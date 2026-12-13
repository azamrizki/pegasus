<!--
@component
SwitchElement — an on/off setting. The value is `true` or `false`; anything else shows off. Like Vueform's toggle,
`label` is the field label and `text` the label beside the switch: with `text`, the label sits above like every other
field (so a switch lines up with its neighbours in a form grid) and the description goes under the switch; without
it, `label` sits beside the switch with the description under it. `horizontal` changes nothing here.

```svelte
<SwitchElement name="active" label={t('common.status')} text={t('common.active')} />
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
        /** the label beside the switch; `label` then sits above it */
        text?: string;
        size?: 'sm' | 'default';
    }

    /**
     * define props
     */
    let { name, label, text, description, info, columns, required, disabled = false, showIf, class: className, size = 'default' }: Props = $props();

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

{#snippet control()}
    <Switch
        id={field.id}
        name={field.name}
        {size}
        checked={field.value === true}
        onCheckedChange={change}
        disabled={field.disabled}
        aria-invalid={field.error ? true : undefined}
    />
{/snippet}

{#if text}
    <FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {required} {showIf} class={className}>
        <div class="form-field-toggle">
            {@render control()}
            <label for={field.id}>{text}</label>
        </div>
    </FormField>
{:else}
    <FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto horizontal {required} {showIf} class={className}>
        {@render control()}
    </FormField>
{/if}
