<!--
@component
FormSteps — a wizard inside an AppForm: a stepper header (number, done / current state, errors), one FormStep visible at
a time (the others stay mounted, hidden, so their fields keep their state and are sent), and its own Back / Next /
submit row. Give the AppForm `actions={null}`: the submit button only shows on the last step.

Next first checks the browser constraints (`required`, `min`, ...) of the visible step, then, when the form validates
with Precognition, asks the server for the step's `fields` and moves on only when they pass; without Precognition it
just moves on. `fields` are the validation rule keys (`email`, `address.city`, `items`, `items.*.name`): the server
validates exactly those, and errors under them (`address.city` for `address`) mark the step. Enter in a text field
goes to the next step instead of submitting. After a submit the server rejected, the first step with errors opens.

```svelte
<AppForm {form} actions={null}>
    <FormSteps submitLabel={t('operator.create')}>
        <FormStep title={t('operator.steps.account')} fields={['username', 'email']}>
            <TextElement name="username" span="half" required />
            <TextElement name="email" type="email" span="half" />
        </FormStep>
        <FormStep title={t('operator.steps.roles')} description={t('operator.steps.rolesHint')} fields={['roles']}>
            ...
        </FormStep>
    </FormSteps>
</AppForm>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';

    import { onMount, untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';
    import { getFormContext } from '../core/context.svelte';
    import { countErrors, FormStepsState, onSubmitErrors, setFormStepsContext } from './structure.svelte';

    import { Button } from '@/frontend/components/ui/button';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Props {
        /** the index of the visible step */
        current?: number;
        onchange?: (index: number) => void;
        /** label of the submit button on the last step; `common.save` by default */
        submitLabel?: string;
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { current = $bindable(0), onchange, submitLabel, class: className, children }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     */
    const form = getFormContext();
    const steps = new FormStepsState(() => current);
    setFormStepsContext(steps);

    /**
     * define variable
     *
     * `reached` is the furthest step opened so far: the header lets the user jump back to any step up to it.
     */
    const errors = $derived(form.form.errors as Record<string, string | undefined>);
    const sending = $derived(form.form.processing || form.busy);
    let reached = $state(untrack(() => current));
    let checking = $state(false);
    let panels = $state<HTMLElement | null>(null);

    /**
     * A rejected submit opens the first step holding one of its errors.
     */
    onMount(() =>
        onSubmitErrors(
            () => form.form.processing,
            (submitted) => {
                const index = steps.items.findIndex((step) => countErrors(submitted, step.fields) > 0);
                if (index >= 0) go(index);
            },
        ),
    );

    /**
     * show a step
     */
    function go(index: number) {
        if (index === steps.current) return;
        current = index;
        reached = Math.max(reached, index);
        onchange?.(index);
    }

    /**
     * the browser constraints of the visible step hold; else show the first broken one
     */
    function reportStepValidity(): boolean {
        const panel = panels?.querySelector<HTMLElement>(':scope > .form-step:not([hidden])');
        const controls = panel?.querySelectorAll<HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement>('input, select, textarea') ?? [];
        for (const control of controls) {
            if (!control.checkValidity()) {
                control.reportValidity();
                return false;
            }
        }
        return true;
    }

    /**
     * check the visible step, then move to the next one
     */
    function next() {
        if (checking || sending || steps.last || !reportStepValidity()) return;
        const target = steps.current + 1;
        const fields = steps.items[steps.current]?.fields ?? [];
        const store = form.form;
        if (!form.precognitive || fields.length === 0 || !store.validate) {
            go(target);
            return;
        }
        checking = true;
        store.validate({
            only: fields as never[],
            onSuccess: () => go(target),
            onFinish: () => (checking = false),
        });
    }

    /**
     * Enter in a text field goes to the next step; only the last step submits.
     */
    function enterAdvances(node: HTMLElement) {
        const handleKeydown = (event: KeyboardEvent) => {
            if (event.key !== 'Enter' || event.defaultPrevented || event.isComposing || steps.last) return;
            if (!(event.target instanceof HTMLInputElement)) return;
            event.preventDefault();
            next();
        };
        node.addEventListener('keydown', handleKeydown);
        return () => node.removeEventListener('keydown', handleKeydown);
    }
</script>

<div class={['form-steps', className]}>
    <ol class="form-steps-header">
        {#each steps.items as step, index (step)}
            {@const count = countErrors(errors, step.fields)}
            <li
                class="form-steps-item"
                data-state={index < steps.current ? 'complete' : index === steps.current ? 'current' : 'upcoming'}
                data-invalid={count > 0 ? '' : undefined}
                aria-current={index === steps.current ? 'step' : undefined}
            >
                <button type="button" class="form-steps-trigger" disabled={index > reached || sending} onclick={() => go(index)}>
                    <span class="form-steps-marker">
                        {#if count > 0}
                            <Icon name="circle-exclamation-point" aria-label={t('form.errorCount', { count })} />
                        {:else if index < steps.current}
                            <Icon name="check" />
                        {:else}
                            {index + 1}
                        {/if}
                    </span>
                    <span class="form-steps-text">
                        <span class="form-steps-title">{step.title}</span>
                        {#if step.description}<span class="form-steps-description">{step.description}</span>{/if}
                    </span>
                </button>
            </li>
        {/each}
    </ol>

    <div bind:this={panels} class="form-steps-panels" {@attach enterAdvances}>
        {@render children()}
    </div>

    <div class="form-steps-nav">
        <span class="form-steps-counter">{t('form.steps.step', { current: steps.current + 1, total: steps.items.length })}</span>
        {#if steps.current > 0}
            <Button type="button" variant="outline" disabled={sending} onclick={() => go(steps.current - 1)}>
                <Icon name="chevron-left" />
                {t('form.steps.back')}
            </Button>
        {/if}
        {#if steps.last}
            <Button type="submit" disabled={sending}>
                {#if sending}
                    <Spinner />
                {/if}
                {submitLabel ?? t('common.save')}
            </Button>
        {:else}
            <Button type="button" disabled={checking || sending} onclick={next}>
                {#if checking}
                    <Spinner />
                {/if}
                {t('form.steps.next')}
                <Icon name="chevron-right" />
            </Button>
        {/if}
    </div>
</div>
