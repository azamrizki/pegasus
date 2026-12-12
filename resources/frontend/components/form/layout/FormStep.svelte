<!--
@component
FormStep — one step of a FormSteps: its title and description in the stepper header, its fields on the 12-column grid.
It stays mounted while another step is shown (hidden), so the fields keep their state. `fields` are the validation
rule keys Next checks (see FormSteps).

```svelte
<FormStep title={t('operator.steps.account')} fields={['username', 'email']}>
    <TextElement name="username" required />
</FormStep>
```
-->
<script lang="ts">
    /**
     * define import
     */
    import type { Snippet } from 'svelte';
    import type { FormStepItem } from '@/frontend/lib/form/layout/structure.svelte';

    import { onDestroy } from 'svelte';
    import { getFormStepsContext } from '@/frontend/lib/form/layout/structure.svelte';

    /**
     * define types
     */
    interface Props {
        title: string;
        description?: string;
        /** validation rule keys checked by Next; their errors mark the step */
        fields?: string[];
        class?: string;
        children: Snippet;
    }

    /**
     * define props
     */
    let { title, description, fields = [], class: className, children }: Props = $props();

    /**
     * define injection
     */
    const steps = getFormStepsContext();
    const item: FormStepItem = {
        get title() {
            return title;
        },
        get description() {
            return description;
        },
        get fields() {
            return fields;
        },
    };
    const unregister = steps.register(item);
    onDestroy(unregister);

    /**
     * define variable
     *
     * The step decides its own visibility from the registry, so the first step is already shown in the server render.
     */
    const visible = $derived(steps.indexOf(item) === steps.current);
</script>

<section class={['form-step', className]} hidden={!visible} aria-label={title}>
    {@render children()}
</section>
