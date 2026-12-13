<!--
@component
CheckboxElement — one yes/no choice. The value is `true` or `false`; anything else shows unchecked. Like Vueform's
checkbox, `label` is the field label and `text` the label beside the box: with `text`, the label sits above like every
other field and the description goes under the box; without it, `label` sits beside the box with the description under
it. `horizontal` changes nothing here.

```svelte
<CheckboxElement name="terms" label={t('auth.fields.terms')} text={t('auth.fields.termsAccept')} />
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
    interface Props extends ElementProps {
        /** the label beside the box; `label` then sits above it */
        text?: string;
    }

    /**
     * define props
     */
    let { name, label, text, description, info, columns, required, disabled = false, showIf, class: className }: Props = $props();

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

{#snippet control()}
    <Checkbox
        id={field.id}
        name={field.name}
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
