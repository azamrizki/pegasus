<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, PasswordElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ password: '', password_confirmation: '' });
</script>

<FieldScope value={values}>
    <PasswordElement name="password" label={t('showcase.form.fields.password')} autocomplete="new-password" maxlength={64} counter required />
    <PasswordElement name="password_confirmation" label={t('showcase.form.fields.passwordConfirmation')} autocomplete="new-password" required />
</FieldScope>
