<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, ObjectElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ address: { street: 'Jl. Braga No. 12', city: 'Bandung', geo: { lat: '-6.9175', lng: '107.6191' } } });
</script>

<FieldScope value={values}>
    <ObjectElement name="address" label={t('showcase.form.fields.address')} description={t('showcase.form.hints.address')}>
        <TextElement name="street" label={t('showcase.form.fields.street')} />
        <TextElement name="city" label={t('showcase.form.fields.addressCity')} />
        <ObjectElement name="geo">
            <TextElement name="lat" label={t('showcase.form.fields.latitude')} inputmode="decimal" />
            <TextElement name="lng" label={t('showcase.form.fields.longitude')} inputmode="decimal" />
        </ObjectElement>
    </ObjectElement>
</FieldScope>
