<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, ToggleGroupElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ align: 'left', days: ['mon', 'wed', 'fri'] });
    const alignments = $derived(['left', 'center', 'right'].map((value) => ({ value, label: t(`showcase.form.options.align.${value}`), description: t('showcase.form.hints.align') })));
    const days = $derived(['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'].map((day) => ({ value: day, label: t(`showcase.form.days.${day}`) })));
</script>

<FieldScope value={values}>
    <ToggleGroupElement name="align" label={t('showcase.form.fields.align')} options={alignments} variant="outline" />
    <ToggleGroupElement name="days" label={t('showcase.form.fields.days')} options={days} multiple variant="outline" spacing={0} />
</FieldScope>
