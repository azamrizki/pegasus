<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, GroupElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ first_name: '', last_name: '', street: '', postal_code: '' });
</script>

<FieldScope value={values}>
    <GroupElement label={t('showcase.form.fields.name')} columns={{ container: { default: 12, lg: 6 } }}>
        <TextElement name="first_name" placeholder={t('showcase.form.fields.firstName')} columns={6} />
        <TextElement name="last_name" placeholder={t('showcase.form.fields.lastName')} columns={6} />
    </GroupElement>
    <GroupElement label={t('showcase.form.fields.address')} description={t('showcase.form.hints.group')} columns={{ container: { default: 12, lg: 6 } }}>
        <TextElement name="street" placeholder={t('showcase.form.fields.street')} columns={8} />
        <TextElement name="postal_code" placeholder={t('showcase.form.fields.postalCode')} columns={4} />
    </GroupElement>
</FieldScope>
