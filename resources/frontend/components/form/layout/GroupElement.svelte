<!--
@component
GroupElement — Vueform's GroupElement: several elements in one labelled cell of the form grid. Unlike ObjectElement
the names are not nested (`street` stays `street`); only the layout groups them. The body is a 12-column grid of its
own, so the children's `columns` (and the system columns, `auto`) follow the group's width. `columns` sizes the group
like any element: `{ container: 6 }`, `{ label: 3 }` (label beside the group), per breakpoint, ...

```svelte
<GroupElement label={t('operator.fields.address')} description={t('operator.hints.address')}>
    <TextElement name="street" columns={8} />
    <TextElement name="zip" columns={4} />
</GroupElement>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ElementColumns } from '@/frontend/lib/form/core/columns';

    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props {
        label?: string;
        /** a muted line under the group */
        description?: string;
        /** shown in a tooltip next to the label */
        info?: string;
        /** Vueform columns of the group in the form grid; the whole row by default */
        columns?: ElementColumns;
        /** render the group only when this returns true; reads the whole form data */
        showIf?: (values: Record<string, unknown>) => boolean;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { label, description, info, columns, showIf, class: className, children }: Props = $props();
</script>

<FormField {label} {description} {info} {columns} {showIf} class={className ? `form-group ${className}` : 'form-group'}>
    <div class="form-group-body">
        {@render children()}
    </div>
</FormField>
