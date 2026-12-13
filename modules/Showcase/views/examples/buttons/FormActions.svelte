<script lang="ts">
    /**
     * define import
     */
    import type { AnyForm } from '@/frontend/components/form';

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseController';
    import { AppForm, ButtonElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(ShowcaseController.submit(), { email: '' });
</script>

<AppForm {form} options={{ preserveScroll: true }}>
    <TextElement name="email" type="email" label={t('showcase.form.fields.email')} prefix="icon:mail" required />

    {#snippet actions(current: AnyForm)}
        <ButtonElement submit icon="send" label={t('showcase.actions.check')} />
        <ButtonElement reset variant="outline" icon="rotate-ccw" label={t('showcase.actions.reset')} disabled={!current.isDirty} />
        <ButtonElement href={ShowcaseController.index.url()} variant="ghost" icon="arrow-left" label={t('common.back')} />
    {/snippet}
</AppForm>
