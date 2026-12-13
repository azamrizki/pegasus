<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, PhoneElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ phone: '+6281234567890', whatsapp: '' });
</script>

<FieldScope value={values}>
    <PhoneElement name="phone" label={t('showcase.form.fields.phone')} />
    <PhoneElement name="whatsapp" label={t('showcase.form.fields.whatsapp')} defaultCountry="SG" description={t('showcase.form.hints.whatsapp')} />
</FieldScope>
