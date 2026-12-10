<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, MatrixElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ ratings: {}, schedule: {} });
    const questions = $derived(['speed', 'support', 'price'].map((value) => ({ value, label: t(`showcase.form.options.questions.${value}`) })));
    const scale = $derived(['poor', 'fair', 'good'].map((value) => ({ value, label: t(`showcase.form.options.scale.${value}`) })));
    const staff = [
        { value: 'ayu', label: 'Ayu' },
        { value: 'rizky', label: 'Rizky' },
        { value: 'dimas', label: 'Dimas' },
    ];
    const weekdays = $derived(['mon', 'tue', 'wed', 'thu', 'fri'].map((day) => ({ value: day, label: t(`showcase.form.days.${day}`) })));
</script>

<FieldScope value={values}>
    <MatrixElement name="ratings" label={t('showcase.form.fields.ratings')} rows={questions} cols={scale} required />
    <MatrixElement name="schedule" type="checkbox" label={t('showcase.form.fields.schedule')} rows={staff} cols={weekdays} />
</FieldScope>
