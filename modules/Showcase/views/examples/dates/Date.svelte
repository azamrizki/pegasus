<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { DateElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ birth_date: '1997-04-12', start_date: '' });
</script>

<FieldScope value={values}>
    <DateElement name="birth_date" label={t('showcase.form.fields.birthDate')} max="2010-12-31" required />
    <DateElement name="start_date" label={t('showcase.form.fields.startDate')} min="2026-01-01" info={t('showcase.form.hints.startDate')} />
</FieldScope>
