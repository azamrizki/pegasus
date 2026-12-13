<!--
@component
GroupForm — the menu group form shared by Create and Edit: the label and the active switch.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { RouteDefinition } from '@/frontend/wayfinder/wayfinder';

    import { useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ModuleGroupController from '@/frontend/wayfinder/actions/Modules/Module/Http/Controllers/ModuleGroupController';
    import { AppForm, SwitchElement, TextElement } from '@/frontend/components/form';

    /**
     * define types
     */
    interface Props {
        /** the target: `ModuleGroupController.store()` or `ModuleGroupController.update(id)` */
        action: RouteDefinition<'post'> | RouteDefinition<'put'>;
        values: { label: string; active: boolean };
    }

    /**
     * define props
     */
    let { action, values }: Props = $props();

    /**
     * define initialization
     *
     * The form is seeded once from the props (the Edit page remounts it per group).
     */
    const { t } = useI18n();
    const form = useForm(
        untrack(() => action),
        untrack(() => ({ label: values.label, active: values.active })),
    );
</script>

<AppForm {form} cancelHref={ModuleGroupController.index.url()}>
    <TextElement name="label" label={t('moduleGroup.fields.label')} placeholder={t('moduleGroup.fields.labelPlaceholder')} required />
    <SwitchElement name="active" label={t('common.status')} text={t('moduleGroup.fields.active')} />
</AppForm>
