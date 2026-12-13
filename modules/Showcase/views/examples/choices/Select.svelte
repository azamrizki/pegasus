<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, SelectElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ country: 'ID', city: '' });
    const countries = [
        { value: 'ID', label: 'Indonesia' },
        { value: 'MY', label: 'Malaysia' },
        { value: 'SG', label: 'Singapore' },
    ];
    const cities = [
        { value: 'jakarta', label: 'Jakarta', group: 'Indonesia' },
        { value: 'bandung', label: 'Bandung', group: 'Indonesia' },
        { value: 'kuala-lumpur', label: 'Kuala Lumpur', group: 'Malaysia' },
        { value: 'singapore', label: 'Singapore', group: 'Singapore' },
    ];
</script>

<FieldScope value={values}>
    <SelectElement name="country" label={t('showcase.form.fields.country')} options={countries} placeholder={t('showcase.form.placeholders.country')} required />
    <SelectElement name="city" label={t('showcase.form.fields.city')} options={cities} emptyLabel={t('common.placeholderSelect')} />
</FieldScope>
