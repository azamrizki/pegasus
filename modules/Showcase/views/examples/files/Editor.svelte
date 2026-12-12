<script lang="ts">
    /**
     * define import
     */
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseController';
    import { AppForm, EditorElement } from '@/frontend/components/form';

    /**
     * define initialization
     *
     * The server treats markup without text (`<p></p>`) as empty and cleans the HTML before it would store it.
     */
    const { t } = useI18n();
    const form = useForm(ShowcaseController.submit(), {
        about: '<p>I build <strong>Laravel</strong> back ends and <em>Svelte</em> dashboards.</p>',
    });
</script>

<AppForm {form} options={{ preserveScroll: true }} submitLabel={t('showcase.actions.check')} submitIcon="send">
    <EditorElement name="about" label={t('showcase.form.fields.about')} placeholder={t('showcase.form.placeholders.about')} maxlength={2000} required />
</AppForm>
