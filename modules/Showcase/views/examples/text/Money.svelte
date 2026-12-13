<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, MoneyElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ salary: 15000000, fee: null });
</script>

<FieldScope value={values}>
    <MoneyElement name="salary" label={t('showcase.form.fields.salary')} currency="IDR" min={0} required />
    <MoneyElement name="fee" label={t('showcase.form.fields.fee')} currency="USD" decimals={2} max={1000} />
</FieldScope>
