<!--
@component
ButtonElement — every button of a form, a FieldScope or a dialog: `submit` sends the AppForm (spinner and disabled
while it is sent or an upload is in flight), `reset` puts the values back, `href` visits a page through Inertia, and
`onclick` runs anything else. In a form grid it takes its `columns` like any element; in a FormActions row (AppForm's
`actions`, a dialog footer) it renders only the button. Outside a form it is a plain button with the same API.

```svelte
<ButtonElement submit icon="send" label={t('notification.send')} />
<ButtonElement reset variant="outline" label={t('common.reset')} />
<ButtonElement href={OperatorController.index.url()} variant="ghost" icon="arrow-left" label={t('common.back')} />
<ButtonElement icon="refresh" variant="outline" loading={reloading} onclick={reload} label={t('common.refresh')} />
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { ButtonSize, ButtonVariant } from '@/frontend/types/components/ui/button';
    import type { IconName } from '@/frontend/components/ui/icon';
    import type { ElementColumns } from '@/frontend/lib/form/core/columns';

    import { router } from '@inertiajs/svelte';

    import { findFormContext, inButtonRow } from '@/frontend/lib/form/core/context.svelte';
    import FormField from '../FormField.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        /** the button text; for an icon-only button give `ariaLabel` instead */
        label?: string;
        /** icon before the label (replaced by the spinner while loading) */
        icon?: IconName;
        /** icon after the label */
        iconRight?: IconName;
        variant?: ButtonVariant;
        size?: ButtonSize;
        /** send the AppForm around it */
        submit?: boolean;
        /** put the values of the AppForm / FieldScope back to the initial ones */
        reset?: boolean;
        /** visit this page (through Inertia unless `external`) */
        href?: string;
        /** with `href`: a full page load or another site, opened by the browser */
        external?: boolean;
        target?: string;
        onclick?: (event: MouseEvent) => void;
        /** show the spinner and block clicks; `submit` buttons follow the form on their own */
        loading?: boolean;
        disabled?: boolean;
        /** take the whole width of its cell */
        full?: boolean;
        /** where the button sits in its cell */
        align?: 'start' | 'center' | 'end';
        /** Vueform columns of its cell in a form grid; without it the button takes the whole row */
        columns?: ElementColumns;
        ariaLabel?: string;
        /** a keyboard hint or a badge after the label */
        children?: Snippet;
        class?: string;
    }

    /**
     * define props
     */
    let {
        label,
        icon,
        iconRight,
        variant = 'default',
        size = 'default',
        submit = false,
        reset = false,
        href,
        external = false,
        target,
        onclick,
        loading = false,
        disabled = false,
        full = false,
        align = 'start',
        columns,
        ariaLabel,
        children,
        class: className,
    }: Props = $props();

    /**
     * define injection
     */
    const form = findFormContext();
    const bare = inButtonRow() || form === null;

    /**
     * define variable
     *
     * A submit follows the form: busy while it is sent or an element still uploads. Other buttons only wait while the
     * form is sent, so Cancel cannot leave in the middle of a save.
     */
    const sending = $derived(submit && !!form && (form.processing || form.busy));
    const busy = $derived(loading || sending);
    const blocked = $derived(disabled || busy || (!!form && !submit && form.processing));
    const type = $derived(submit ? 'submit' : 'button');

    /**
     * run the button: reset, an Inertia visit, or the caller's handler
     */
    function handleClick(event: MouseEvent) {
        if (blocked) {
            event.preventDefault();
            return;
        }
        onclick?.(event);
        if (event.defaultPrevented) return;
        if (reset) form?.reset();
        if (href && !external && !target) {
            event.preventDefault();
            router.visit(href);
        }
    }
</script>

{#snippet button()}
    <Button
        {type}
        {variant}
        {size}
        href={href}
        {target}
        disabled={blocked}
        aria-busy={busy || undefined}
        aria-label={ariaLabel}
        class={['form-button', full && 'w-full', bare && className]}
        onclick={handleClick}
    >
        {#if busy}
            <Spinner />
        {:else if icon}
            <Icon name={icon} />
        {/if}
        {label}
        {@render children?.()}
        {#if iconRight}<Icon name={iconRight} />{/if}
    </Button>
{/snippet}

{#if bare}
    {@render button()}
{:else}
    <FormField {columns} class={className ? `form-field-button ${className}` : 'form-field-button'}>
        <div class="form-button-cell" data-align={align}>{@render button()}</div>
    </FormField>
{/if}
