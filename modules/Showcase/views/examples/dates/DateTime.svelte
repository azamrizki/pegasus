<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { DateTimeElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ publish_at: '' });
</script>

<FieldScope value={values}>
    <DateTimeElement name="publish_at" label={t('showcase.form.fields.publishAt')} minuteStep={30} min="2026-01-01" />
</FieldScope>
