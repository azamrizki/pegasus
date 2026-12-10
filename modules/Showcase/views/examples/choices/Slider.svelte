<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, SliderElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ experience: 6, salary_range: [15, 30] });
</script>

<FieldScope value={values}>
    <SliderElement name="experience" label={t('showcase.form.fields.experience')} min={0} max={40} showValue format={(value) => t('showcase.form.units.yearsCount', { count: value })} />
    <SliderElement name="salary_range" label={t('showcase.form.fields.salaryRange')} range min={0} max={100} step={5} showValue format={(value) => t('showcase.form.units.million', { value })} />
</FieldScope>
