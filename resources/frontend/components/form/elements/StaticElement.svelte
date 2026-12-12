<!--
@component
StaticElement — read-only content laid out like a field (label, description, columns), with no value in the form data:
a `content` string, a `value` shown in a read-only input (a username that cannot change), or any markup as `children`.

```svelte
<StaticElement label={t('operator.fields.username')} value={operator.username} />
<StaticElement label={t('operator.fields.createdAt')} content={operator.created_at} />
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
    import type { ElementProps } from '@/frontend/types/components/form';

    import { Input } from '@/frontend/components/form/controls/input';
    import FormField from '../FormField.svelte';

    /**
     * define types
     */
    interface Props extends Omit<ElementProps, 'name' | 'required' | 'disabled'> {
        /** text to show; `children` wins when both are given */
        content?: string;
        /** shown in a read-only input, like a field that cannot be edited */
        value?: string | number | null;
        children?: Snippet;
    }

    /**
     * define props
     */
    let { label, description, info, columns, horizontal, showIf, class: className, content, value, children }: Props = $props();

    /**
     * define variable
     */
    const id = $props.id();
</script>

<FormField {label} labelFor={value !== undefined && !children ? id : undefined} {description} {info} {columns} auto {horizontal} {showIf} class={className}>
    {#if children}
        <div class="form-static">{@render children()}</div>
    {:else if value !== undefined}
        <Input {id} value={value ?? ''} readonly class="form-static-input" />
    {:else}
        <div class="form-static">{content}</div>
    {/if}
</FormField>
