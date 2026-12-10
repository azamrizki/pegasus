<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, OtpElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ code: '', voucher: '' });
</script>

<FieldScope value={values}>
    <OtpElement name="code" label={t('showcase.form.fields.code')} separator />
    <OtpElement name="voucher" label={t('showcase.form.fields.voucher')} length={8} pattern="alphanumeric" description={t('showcase.form.hints.voucher')} />
</FieldScope>
