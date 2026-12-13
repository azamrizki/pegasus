<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, SignatureElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ signature: null });
</script>

<FieldScope value={values}>
    <SignatureElement name="signature" label={t('showcase.form.fields.signature')} height={160} required />
</FieldScope>
