<!--
@component
FormField — the frame of every form element: label (with `*` and an info tooltip), the control, a description and the
error of the field, the grid span and the `showIf` condition. Elements render their control as `children`; pass
`labelFor` when the label targets a single control, leave it out for groups (it becomes a legend-like title).
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { FieldSpan } from './types';

    import { getFormContext } from './core/context.svelte';

    import { Field, FieldContent, FieldDescription, FieldError, FieldLabel, FieldTitle } from '@/frontend/components/ui/field';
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
        span?: FieldSpan;
        horizontal?: boolean;
        required?: boolean;
        showIf?: (values: Record<string, unknown>) => boolean;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { label, labelFor, description, info, error, span = 'full', horizontal = false, required = false, showIf, class: className, children }: Props = $props();

    /**
     * define injection
     */
    const form = getFormContext();

    /**
     * define variable
     */
    const visible = $derived(showIf ? showIf(form.values) : true);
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
    <Field class={['form-field', className]} data-span={span} data-invalid={error ? 'true' : undefined} orientation={horizontal ? 'horizontal' : 'vertical'}>
        {#if horizontal}
            {@render children()}
            <FieldContent>
                {@render title()}
                {#if description}<FieldDescription>{description}</FieldDescription>{/if}
                <FieldError errors={[{ message: error }]} />
            </FieldContent>
        {:else}
            {@render title()}
            {@render children()}
            {#if description}<FieldDescription>{description}</FieldDescription>{/if}
            <FieldError errors={[{ message: error }]} />
        {/if}
    </Field>
{/if}
