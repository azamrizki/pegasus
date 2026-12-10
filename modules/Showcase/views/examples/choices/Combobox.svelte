<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { ComboboxElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ city: 'bandung' });
    const cities = [
        { value: 'jakarta', label: 'Jakarta', group: 'Indonesia' },
        { value: 'bandung', label: 'Bandung', group: 'Indonesia' },
        { value: 'surabaya', label: 'Surabaya', group: 'Indonesia' },
        { value: 'kuala-lumpur', label: 'Kuala Lumpur', group: 'Malaysia' },
        { value: 'penang', label: 'Penang', group: 'Malaysia' },
        { value: 'bangkok', label: 'Bangkok', group: 'Thailand' },
    ];
</script>

<FieldScope value={values}>
    <ComboboxElement name="city" label={t('showcase.form.fields.city')} options={cities} placeholder={t('showcase.form.placeholders.city')} clearable />
</FieldScope>
