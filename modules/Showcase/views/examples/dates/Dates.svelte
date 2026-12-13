<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { DatesElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ holidays: [] });
</script>

<FieldScope value={values}>
    <DatesElement name="holidays" label={t('showcase.form.fields.holidays')} min="2026-01-01" maxDates={5} description={t('showcase.form.hints.holidays')} />
</FieldScope>
