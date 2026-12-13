<!--
@component
PermissionMatrixElement — the PermissionMatrix (resources × actions checkbox grid, with a sidebar view when `modules`
is given) bound to the form field `name`: the value is the ticked permission names (a string array), the error is the
field's or the first of its items (`permissions.3`). Takes the whole row by default.

```svelte
<PermissionMatrixElement name="permissions" label={t('role.fields.permissions')} items={permissions} {modules} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ElementProps, ModuleOption, PermissionItem } from '@/frontend/types/components/form';

    import { useField } from '@/frontend/lib/form/core/useField.svelte';

    import FormField from '../FormField.svelte';
    import { PermissionMatrix } from '../controls';

    /**
     * define types
     */
    interface Props extends Omit<ElementProps, 'horizontal' | 'required'> {
        items: PermissionItem[];
        /** RbacService::menuRows(): unlocks the sidebar view */
        modules?: ModuleOption[];
    }

    /**
     * define props
     */
    let { name, label, description, info, columns, disabled = false, showIf, class: className, items, modules = [] }: Props = $props();

    /**
     * define injection
     */
    const field = useField<string[] | null>(
        () => name,
        () => disabled,
    );

    /**
     * define variable
     */
    const selected = $derived(Array.isArray(field.value) ? field.value : []);

    /**
     * a tick changed: store the list and validate it (a checkbox has no blur to wait for)
     */
    function change(next: string[]) {
        field.value = next;
        field.blur();
    }
</script>

<FormField {description} {info} {columns} {showIf} class={className}>
    <PermissionMatrix name={field.name} {label} {items} {modules} bind:value={() => selected, change} disabled={field.disabled} error={field.error} />
</FormField>
