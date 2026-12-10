<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { DateRangeElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ leave_start: '', leave_end: '' });
</script>

<FieldScope value={values}>
    <DateRangeElement name="leave_start" endName="leave_end" label={t('showcase.form.fields.leave')} min="2026-01-01" description={t('showcase.form.hints.leave')} />
</FieldScope>
