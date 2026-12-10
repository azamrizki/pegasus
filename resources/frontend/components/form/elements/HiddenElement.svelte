<!--
@component
HiddenElement — keeps a value in the form data without showing a field. When the form data has nothing at `name` yet,
`value` is written there once; a value already in the data wins. Put the key in the `useForm()` data instead when the
form must start clean (`isDirty`), and use this element for values a nested row or a condition adds.

```svelte
<HiddenElement name="source" value="dashboard" />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import { untrack } from 'svelte';

    import { getFormContext } from '../core/context.svelte';
    import { setPath } from '../core/path';
    import { useField } from '../core/useField.svelte';

    /**
     * define types
     */
    interface Props {
        name: string;
        /** written to the form data once, when it has nothing at `name` */
        value?: unknown;
    }

    /**
     * define props
     */
    let { name, value }: Props = $props();

    /**
     * define injection
     */
    const form = getFormContext();
    const field = useField(() => name);

    /**
     * define variable
     *
     * Seeded once at init (untracked): later prop changes do not overwrite what the form holds. Written straight into
     * the data, so Precognition does not validate a value the operator never touched.
     */
    untrack(() => {
        if (field.value === undefined && value !== undefined) setPath(form.form as unknown as Record<string, unknown>, field.name, value);
    });
    const stored = $derived(field.value === null || field.value === undefined ? '' : String(field.value));
</script>

<input type="hidden" name={field.name} value={stored} />
