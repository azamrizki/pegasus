<script lang="ts">
    /**
     * define import
     */
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseController';
    import { AppForm, FileElement } from '@/frontend/components/form';

    /**
     * define initialization
     *
     * The files go straight to the bucket while the operator picks them; the form sends their upload tokens, which
     * ElementShowcaseRequest checks with PendingUploadRule. Saving waits for running uploads.
     */
    const { t } = useI18n();
    const form = useForm(ShowcaseController.submit(), { avatar: null, attachments: [] });
</script>

<AppForm {form} options={{ preserveScroll: true, onSuccess: () => form.reset() }} submitLabel={t('showcase.actions.check')} submitIcon="send">
    <FileElement name="avatar" label={t('showcase.form.fields.avatar')} accept="image/*" maxSize={2048} description={t('showcase.form.hints.avatar')} columns="auto" />
    <FileElement
        name="attachments"
        label={t('showcase.form.fields.attachments')}
        multiple
        maxFiles={3}
        accept=".pdf,image/*"
        maxSize={5120}
        description={t('showcase.form.hints.attachmentsNew')}
        columns="auto"
    />
</AppForm>
