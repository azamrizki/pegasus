<!--
@component
AppForm — the form shell around a `useForm()` store: submits it, shares it with the elements inside (value by dot path,
server errors, busy state, Precognition), lays them out on a 12-column grid, and renders Save / Cancel unless
`actions` replaces them.

Create the store with the Wayfinder route so Laravel Precognition can validate fields live against the FormRequest
(text fields on blur, choices on change); the route needs nothing extra, `HandlePrecognitiveRequests` is global.

```svelte
<script lang="ts">
    const form = useForm(OperatorController.store(), { username: '', email: '', role: '' });
</script>

<AppForm {form} cancelHref={OperatorController.index.url()} saveShortcut>
    <TextElement name="username" label={t('operator.fields.username')} required />
    <TextElement name="email" type="email" label={t('operator.fields.email')} />
    <SelectElement name="role" label={t('operator.fields.role')} options={roles} />
</AppForm>
```

A store made without a route (`useForm({ ... })`) needs `action` (a Wayfinder route: `{ url, method }`).
-->
<script lang="ts">
    /**
     * define import
     */
    import type { UrlMethodPair, UseFormSubmitOptions } from '@inertiajs/core';
    import type { Snippet } from 'svelte';
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { ElementColumns } from '@/frontend/lib/form/core/columns';
    import type { AnyForm, PrecognitiveMode } from '@/frontend/lib/form/core/context.svelte';

    import { router } from '@inertiajs/svelte';
    import { onMount } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useShortcut } from '@/frontend/composables/useShortcut';

    import { FormContextState, setFormContext } from '@/frontend/lib/form/core/context.svelte';
    import FormActions from './layout/FormActions.svelte';

    /**
     * define types
     */
    interface Props {
        form: AnyForm;
        /** where to send a store made without a route */
        action?: UrlMethodPair;
        /** visit options of the submit (preserveScroll, onSuccess, ...) */
        options?: UseFormSubmitOptions;
        /** when Precognition validates a field; `blur` by default, `false` to turn it off */
        precognitive?: PrecognitiveMode;
        /** `grid`: 12 columns, each element sized by its `columns`; `stack`: one column */
        layout?: 'grid' | 'stack';
        /** default `columns` of every element (Vueform's form-level option); an element's own `columns` wins */
        columns?: ElementColumns;
        disabled?: boolean;
        /** submit with `mod+s` (⌘S / Ctrl+S) and show the tip next to the buttons */
        saveShortcut?: boolean;
        /** ask before leaving the page with unsaved changes */
        confirmLeave?: boolean;
        /** label of the default submit button; `common.save` by default */
        submitLabel?: string;
        /** icon of the default submit button (`send`, `device-floppy`, ...) */
        submitIcon?: IconName;
        /** where the default Cancel button goes; without it (and `oncancel`) there is no Cancel */
        cancelHref?: string;
        oncancel?: () => void;
        /** replaces the default Save / Cancel row; `null` renders no buttons */
        actions?: Snippet<[AnyForm]> | null;
        /** replaces the submit itself (the form is still validated by the browser first) */
        onsubmit?: (form: AnyForm) => void;
        id?: string;
        autocomplete?: 'on' | 'off';
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let {
        form,
        action,
        options = {},
        precognitive = 'blur',
        layout = 'grid',
        columns,
        disabled = false,
        saveShortcut = false,
        confirmLeave = false,
        submitLabel,
        submitIcon,
        cancelHref,
        oncancel,
        actions,
        onsubmit,
        id,
        autocomplete,
        class: className,
        children,
    }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const shortcut = useShortcut();

    /**
     * define injection
     */
    const generatedId = $props.id();
    const context = new FormContextState({
        data: () => form as unknown as Record<string, unknown>,
        errors: () => form.errors as Record<string, string | undefined>,
        setErrors: (errors) => {
            form.clearErrors();
            form.setError(errors as never);
        },
        processing: () => form.processing,
        reset: () => {
            form.reset();
            form.clearErrors();
        },
        form: () => form,
        id: () => id ?? generatedId,
        precognitive: () => precognitive,
        disabled: () => disabled,
        columns: () => columns,
    });
    setFormContext(context);

    /**
     * define variable
     */
    let element = $state<HTMLFormElement | null>(null);

    /**
     * Unsaved changes: Inertia visits away (GET) are confirmed in the page, a reload or a closed tab by the browser.
     */
    onMount(() =>
        router.on('before', (event) => {
            if (!confirmLeave || !form.isDirty || form.processing) return;
            if (event.detail.visit.method !== 'get') return;
            if (!window.confirm(t('form.leaveConfirm'))) event.preventDefault();
        }),
    );

    /**
     * send the form: through `onsubmit`, the store's own route, or `action`
     */
    function submit() {
        if (context.disabled || context.busy) return;
        if (onsubmit) {
            onsubmit(form);
            return;
        }
        if (action) form.submit(action.method, action.url, options);
        else form.submit(options);
    }

    /**
     * the browser checked `required` & co., now submit through Inertia
     */
    function handleSubmit(event: SubmitEvent) {
        event.preventDefault();
        submit();
    }

    /**
     * `mod+s` (⌘S / Ctrl+S) saves
     */
    function handleKeydown(event: KeyboardEvent) {
        if (!saveShortcut || !shortcut.match(event, 'mod+s')) return;
        event.preventDefault();
        if (element?.reportValidity() !== false) submit();
    }

    /**
     * the browser's own prompt on reload or close
     */
    function handleBeforeUnload(event: BeforeUnloadEvent) {
        if (confirmLeave && form.isDirty && !form.processing) event.preventDefault();
    }
</script>

<svelte:window onkeydown={handleKeydown} onbeforeunload={handleBeforeUnload} />

<form bind:this={element} id={id ?? generatedId} class={['app-form', className]} data-layout={layout} {autocomplete} onsubmit={handleSubmit}>
    {@render children()}
    {#if actions === undefined}
        <FormActions {submitLabel} {submitIcon} {cancelHref} {oncancel} {saveShortcut} />
    {:else if actions}
        <FormActions>{@render actions(form)}</FormActions>
    {/if}
</form>
