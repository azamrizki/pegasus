<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, FormSection, PasswordElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ name: '', email: '', password: '' });
</script>

<FieldScope value={values}>
    <FormSection title={t('showcase.form.sections.identity')} description={t('showcase.form.sections.identityHint')}>
        <TextElement name="name" label={t('showcase.form.fields.name')} required />
        <TextElement name="email" type="email" label={t('showcase.form.fields.email')} required />
    </FormSection>
    <FormSection title={t('showcase.form.sections.security')} separated>
        <PasswordElement name="password" label={t('showcase.form.fields.password')} autocomplete="new-password" />
    </FormSection>
</FieldScope>
