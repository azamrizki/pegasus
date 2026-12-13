<!--
@component
FormField — the frame of every form element: label (with `*` and an info tooltip), the control, a description (one
line, the rest in a tooltip: FieldHint) and the error of the field, its `columns` and the `showIf` condition. Elements
render their control as `children`; pass `labelFor` when the label targets a single control, leave it out for groups
(it becomes a legend-like title).

`columns` is Vueform's option (lib/form/core/columns.ts): the container size in the form grid, and with `label` / `wrapper`
below 12 the label beside the control and the control narrower. Without `columns` here or on AppForm, `auto` puts the
field on the system columns (compact elements) and a plain FormField takes the whole row.

```svelte
<FormField label={t('module.fields.icon')} labelFor={field.id} error={field.error} columns="auto">...</FormField>
<FormField label={t('x.fields.code')} labelFor={id} columns={{ container: { default: 12, lg: 6 }, label: { default: 12, md: 4 } }}>...</FormField>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ElementColumns } from '@/frontend/lib/form/core/columns';

    import { columnsLayout } from '@/frontend/lib/form/core/columns';
    import { getFormContext } from '@/frontend/lib/form/core/context.svelte';

    import FieldHint from './FieldHint.svelte';
    import { Field, FieldContent, FieldError, FieldLabel, FieldTitle } from '@/frontend/components/form/controls/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Tooltip, TooltipContent, TooltipTrigger } from '@/frontend/components/ui/tooltip';

    /**
     * define types
     */
    interface Props {
        label?: string;
        /** the control id; without it the label is a plain title (checkbox groups, radio groups) */
        labelFor?: string;
        description?: string;
        info?: string;
        error?: string;
        /** Vueform columns: container / label / wrapper sizes, per breakpoint, or `'auto'` */
        columns?: ElementColumns;
        /** without `columns` (here or on AppForm), sit on the system columns instead of the whole row */
        auto?: boolean;
        horizontal?: boolean;
        required?: boolean;
        showIf?: (values: Record<string, unknown>) => boolean;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { label, labelFor, description, info, error, columns, auto = false, horizontal = false, required = false, showIf, class: className, children }: Props = $props();

    /**
     * define injection
     */
    const form = getFormContext();

    /**
     * define variable
     */
    const visible = $derived(showIf ? showIf(form.values) : true);
    const layout = $derived(columnsLayout([form.columns, columns], { auto, hasLabel: !!label, inner: !horizontal }));
    const split = $derived(layout.tokens.split(' ').includes('grid'));
</script>

{#snippet title()}
    {#if label}
        {#if labelFor}
            <FieldLabel for={labelFor}>
                {label}{#if required}<span class="form-field-required" aria-hidden="true">*</span>{/if}
                {@render tip()}
            </FieldLabel>
        {:else}
            <FieldTitle>
                {label}{#if required}<span class="form-field-required" aria-hidden="true">*</span>{/if}
                {@render tip()}
            </FieldTitle>
        {/if}
    {/if}
{/snippet}

{#snippet tip()}
    {#if info}
        <Tooltip>
            <TooltipTrigger>
                {#snippet child({ props })}
                    <span {...props} class="form-field-info" aria-label={info}><Icon name="tabler:info-circle" /></span>
                {/snippet}
            </TooltipTrigger>
            <TooltipContent>{info}</TooltipContent>
        </Tooltip>
    {/if}
{/snippet}

{#if visible}
    <Field
        class={['form-field', className]}
        data-col={layout.tokens || undefined}
        style={layout.style || undefined}
        data-invalid={error ? 'true' : undefined}
        orientation={horizontal ? 'horizontal' : 'vertical'}
    >
        {#if horizontal}
            {@render children()}
            <FieldContent>
                {@render title()}
                {#if description}<FieldHint text={description} />{/if}
                <FieldError errors={[{ message: error }]} />
            </FieldContent>
        {:else if split}
            {#if label}<div class="form-field-label">{@render title()}</div>{/if}
            <div class="form-field-inner">
                <div class="form-field-control">{@render children()}</div>
                {#if description}<FieldHint text={description} />{/if}
                <FieldError errors={[{ message: error }]} />
            </div>
        {:else}
            {@render title()}
            {@render children()}
            {#if description}<FieldHint text={description} />{/if}
            <FieldError errors={[{ message: error }]} />
        {/if}
    </Field>
{/if}
