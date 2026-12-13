<script lang="ts">
    /**
     * define import
     */
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseController';
    import { AppForm, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     *
     * A store made with a Wayfinder route is a Precognition store: each field is checked by the FormRequest when it
     * is left (`precognitive="blur"`, the default), with the same rules the submit runs. `admin` is a username only
     * the server knows to refuse.
     */
    const { t } = useI18n();
    const form = useForm(ShowcaseController.submit(), { username: '', email: '', website: '' });
</script>

<AppForm {form} options={{ preserveScroll: true }} submitLabel={t('showcase.actions.check')} submitIcon="send">
    <TextElement name="username" label={t('showcase.form.fields.username')} description={t('showcase.form.hints.reserved')} required />
    <TextElement name="email" type="email" label={t('showcase.form.fields.email')} prefix="icon:mail" required />
    <TextElement name="website" type="url" label={t('showcase.form.fields.website')} prefix="icon:globe" placeholder="https://" />
</AppForm>
