<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { CheckboxElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ newsletter: true, terms: false });
</script>

<FieldScope value={values}>
    <CheckboxElement name="newsletter" label={t('showcase.form.fields.newsletter')} description={t('showcase.form.hints.newsletter')} />
    <CheckboxElement name="terms" label={t('showcase.form.fields.terms')} required />
</FieldScope>
