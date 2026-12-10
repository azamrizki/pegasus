<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, SelectElement, TextElement, TextareaElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * Leave `columns` out and the system columns lay the fields out; set it to override, as in Vueform:
     * a number or `{ default, sm, md, ... }` sizes the container, `label` / `wrapper` put the label beside the control.
     */
    const values = $state({ street: '', postal_code: '', city: '', country: 'ID', notes: '' });
    const countries = [
        { value: 'ID', label: 'Indonesia' },
        { value: 'MY', label: 'Malaysia' },
    ];
</script>

<FieldScope value={values}>
    <TextElement name="street" label={t('showcase.form.fields.street')} columns={{ default: 12, md: 6 }} />
    <TextElement name="postal_code" label={t('showcase.form.fields.postalCode')} columns={{ default: 12, sm: 4, md: 2 }} />
    <TextElement name="city" label={t('showcase.form.fields.addressCity')} columns={{ default: 12, sm: 8, md: 4 }} />
    <SelectElement name="country" label={t('showcase.form.fields.country')} options={countries} columns={{ container: 12, label: { default: 12, md: 3 }, wrapper: { default: 12, md: 6 } }} />
    <TextareaElement name="notes" label={t('showcase.form.fields.notes')} rows={2} columns={{ label: { default: 12, md: 3 } }} />
</FieldScope>
