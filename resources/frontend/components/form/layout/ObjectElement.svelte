<!--
@component
ObjectElement — groups fields under an object of the form data: the elements inside bind to `<name>.<field>` and keep
the 12-column grid. Objects nest (`name` is relative to an outer ObjectElement or ListElement row), and the object is
created as `{}` when the data has none yet. An error on the object key itself shows under the title.

```svelte
<AppForm {form}>
    <ObjectElement name="address" label={t('operator.fields.address')}>
        <TextElement name="street" label={t('operator.fields.street')} />
        <TextElement name="city" label={t('operator.fields.city')} />
        <ObjectElement name="geo">
            <TextElement name="lat" />
            <TextElement name="lng" />
        </ObjectElement>
    </ObjectElement>
</AppForm>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ElementColumns } from '../core/columns';

    import { untrack } from 'svelte';
    import { columnsLayout } from '../core/columns';
    import { getFormContext, getNamePrefix, setNamePrefixContext } from '../core/context.svelte';
    import { getPath, joinName, setPath } from '../core/path';

    import { FieldError } from '@/frontend/components/ui/field';

    /**
     * define types
     */
    interface Props {
        /** the object key, relative to an outer ObjectElement or ListElement row */
        name: string;
        label?: string;
        description?: string;
        /** Vueform columns of the block in the form grid (the container part); the whole row by default */
        columns?: ElementColumns;
        /** a line above the object */
        separated?: boolean;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { name, label, description, columns, separated = false, class: className, children }: Props = $props();

    /**
     * define injection
     */
    const form = getFormContext();
    const layout = $derived(columnsLayout([form.columns, columns], { auto: false, hasLabel: false, inner: false }));
    const outer = getNamePrefix();
    const prefix = $derived(joinName(outer?.(), name));
    setNamePrefixContext(() => prefix);

    /**
     * define variable
     *
     * The data needs the object before its fields write into it; an existing value is never replaced. Writing during
     * init is untracked, and the same on the server and the client.
     */
    untrack(() => {
        const current = getPath(form.form, prefix);
        if (current === null || typeof current !== 'object') setPath(form.form as unknown as Record<string, unknown>, prefix, {});
    });
    const error = $derived((form.form.errors as Record<string, string | undefined>)[prefix]);

</script>

<section class={['form-object', className]} data-col={layout.tokens || undefined}
    style={layout.style || undefined} data-separated={separated ? '' : undefined} data-invalid={error ? '' : undefined}>
    {#if label || description || error}
        <header class="form-object-header">
            {#if label}<h3 class="form-object-title">{label}</h3>{/if}
            {#if description}<p class="form-object-description">{description}</p>{/if}
            <FieldError errors={[{ message: error }]} />
        </header>
    {/if}
    <div class="form-object-body">
        {@render children()}
    </div>
</section>
