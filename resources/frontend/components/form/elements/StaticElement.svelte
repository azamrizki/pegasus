<!--
@component
StaticElement — read-only content laid out like a field (label, description, span), with no value in the form data:
a `content` string, or any markup as `children`.

```svelte
<StaticElement label={t('operator.fields.createdAt')} content={operator.created_at} span="half" />
<StaticElement label={t('operator.fields.roles')}>
    <RoleBadges roles={operator.roles} />
</StaticElement>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ElementProps } from '../types';

    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends Omit<ElementProps, 'name' | 'required' | 'disabled'> {
        /** text to show; `children` wins when both are given */
        content?: string;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { label, description, info, span, horizontal, showIf, class: className, content, children }: Props = $props();
</script>

<FormField {label} {description} {info} {span} {horizontal} {showIf} class={className}>
    <div class="form-static">
        {#if children}
            {@render children()}
        {:else}
            {content}
        {/if}
    </div>
</FormField>
