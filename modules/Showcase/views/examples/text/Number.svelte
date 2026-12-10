<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, NumberElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ quantity: 1, price: null, age: 29 });
</script>

<FieldScope value={values}>
    <NumberElement name="quantity" label={t('showcase.form.fields.quantity')} min={1} max={99} required />
    <NumberElement name="price" label={t('showcase.form.fields.price')} min={0} step={0.5} decimals={2} prefix="Rp" />
    <NumberElement name="age" label={t('showcase.form.fields.age')} min={18} max={120} suffix={t('showcase.form.units.years')} />
</FieldScope>
