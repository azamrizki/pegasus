<!--
@component
PinElement — the 6-digit PIN on PinInput: digits only, every box masked. The value is the typed digits (a string);
a complete PIN is validated at once and handed to `onComplete`.

```svelte
<PinElement name="pin" label={t('settings.pin.new')} required onComplete={() => form.submit()} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import FormField from '../FormField.svelte';
    import { PinInput } from '../controls';

    /**
     * define types
     */
    interface Props extends ElementProps {
        /** called with the PIN once all 6 digits are typed */
        onComplete?: (value: string) => void;
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, horizontal, required, disabled = false, showIf, class: className, onComplete }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string | null>(
        () => name,
        () => disabled,
    );

    /**
     * validate the full PIN and tell the caller
     */
    function complete(value: string) {
        field.blur();
        onComplete?.(value);
    }
</script>

<FormField {label} labelFor={field.id} {description} {info} error={field.error} {columns} auto {horizontal} {required} {showIf} class={className}>
    <PinInput id={field.id} bind:value={() => field.value ?? '', (next) => (field.value = next)} invalid={!!field.error} disabled={field.disabled} onComplete={complete} />
</FormField>
