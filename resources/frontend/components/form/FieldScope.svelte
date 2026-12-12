<!--
@component
FieldScope — the elements of the kit without a form around them: each element reads and writes `value` by its `name`
(dot paths work), so table filters, a toolbar search or a settings bar use the same TextElement / SelectElement /
SwitchElement as a form. Nothing is sent: react in `onchange`, or read the bound object. Bind a `$state` object, the
elements change it in place.

```svelte
<script lang="ts">
    const toolbar = $state({ search: '', archived: false });
</script>

<FieldScope bind:value={toolbar} layout="inline" onchange={() => table.reload()}>
    <TextElement name="search" type="search" placeholder={t('common.search')} prefix="icon:search" />
    <SwitchElement name="archived" label={t('common.archived')} />
</FieldScope>
```

`layout`: `grid` (12 columns, `columns` like AppForm), `inline` (one wrapping row, each element as wide as it needs,
for toolbars) or `stack` (one column).
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ElementColumns } from '@/frontend/lib/form/core/columns';

    import { untrack } from 'svelte';

    import { FormContextState, setFormContext } from '@/frontend/lib/form/core/context.svelte';

    /**
     * define types
     */
    interface Props {
        /** the object the elements read and write by `name`; bind a `$state` object */
        value: Record<string, unknown>;
        /** errors by dot path, shown under the elements like server errors */
        errors?: Record<string, string | undefined>;
        /** `grid`: 12 columns sized by `columns`; `inline`: one wrapping row; `stack`: one column */
        layout?: 'grid' | 'inline' | 'stack';
        /** default `columns` of every element (grid layout); an element's own `columns` wins */
        columns?: ElementColumns;
        disabled?: boolean;
        /** work in flight (a reload): the elements are disabled meanwhile */
        processing?: boolean;
        /** a field changed through its element: its full name, the new value and the whole object */
        onchange?: (name: string, value: unknown, values: Record<string, unknown>) => void;
        /** a ButtonElement `reset` put every value back to the one the scope started with */
        onreset?: (values: Record<string, unknown>) => void;
        id?: string;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let {
        value = $bindable(),
        errors = $bindable({}),
        layout = 'grid',
        columns,
        disabled = false,
        processing = false,
        onchange,
        onreset,
        id,
        class: className,
        children,
    }: Props = $props();

    /**
     * define injection
     */
    const generatedId = $props.id();
    const initial = untrack(() => $state.snapshot(value));
    setFormContext(
        new FormContextState({
            data: () => value,
            errors: () => errors,
            setErrors: (next) => (errors = next),
            processing: () => processing,
            form: () => null,
            id: () => id ?? generatedId,
            precognitive: () => false,
            disabled: () => disabled,
            columns: () => columns,
            changed: (name, next) => onchange?.(name, next, value),
            reset,
        }),
    );

    /**
     * put every value back to the initial one, in place, so bound objects stay the same
     */
    function reset() {
        for (const key of Object.keys(value)) delete value[key];
        Object.assign(value, structuredClone(initial));
        errors = {};
        onreset?.(value);
    }
</script>

<div id={id ?? generatedId} class={['app-form field-scope', className]} data-layout={layout}>
    {@render children()}
</div>
