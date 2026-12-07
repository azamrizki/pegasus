<script lang="ts">
    /**
     * define import
     */
    import { Form, router } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ModuleGroupController from '@/frontend/actions/Modules/Module/Http/Controllers/ModuleGroupController';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { Switch } from '@/frontend/components/ui/switch';

    /**
     * define types
     */
    interface Props {
        /** the target: `ModuleGroupController.store.form()` or `ModuleGroupController.update.form(id)` */
        action: { action: string; method: 'get' | 'post' | 'put' | 'patch' | 'delete' };
        values: { label: string; active: boolean };
    }

    /**
     * define props
     */
    let { action, values }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const id = $props.id();
</script>

<Form {...action} class="crud-form">
    {#snippet children({ errors, processing })}
        <Field data-invalid={!!errors.label}>
            <FieldLabel for="{id}-label">{t('moduleGroup.fields.label')}</FieldLabel>
            <Input id="{id}-label" name="label" value={values.label} placeholder={t('moduleGroup.fields.labelPlaceholder')} disabled={processing} aria-invalid={!!errors.label} required />
            <FieldError errors={[{ message: errors.label }]} />
        </Field>

        <Field orientation="horizontal">
            <Switch id="{id}-active" name="active" value="1" defaultChecked={values.active} disabled={processing} />
            <FieldLabel for="{id}-active">{t('moduleGroup.fields.active')}</FieldLabel>
        </Field>

        <div class="crud-form-actions">
            <Button type="submit" disabled={processing}>
                {#if processing}
                    <Spinner />
                {/if}
                {t('common.save')}
            </Button>
            <Button type="button" variant="outline" disabled={processing} onclick={() => router.visit(ModuleGroupController.index.url())}>{t('common.cancel')}</Button>
        </div>
    {/snippet}
</Form>
