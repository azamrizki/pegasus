<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, SwitchElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ is_company: false, company: '', tax_id: '' });
</script>

<FieldScope value={values}>
    <SwitchElement name="is_company" label={t('showcase.form.fields.isCompany')} description={t('showcase.form.hints.isCompany')} />
    <TextElement name="company" label={t('showcase.form.fields.company')} required showIf={(data) => data.is_company === true} />
    <TextElement name="tax_id" label={t('showcase.form.fields.taxId')} showIf={(data) => data.is_company === true} />
</FieldScope>
