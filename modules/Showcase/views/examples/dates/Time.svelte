<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, TimeElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ meeting_time: '09:30', opens_at: '' });
</script>

<FieldScope value={values}>
    <TimeElement name="meeting_time" label={t('showcase.form.fields.meetingTime')} minuteStep={15} required />
    <TimeElement name="opens_at" label={t('showcase.form.fields.opensAt')} minuteStep={30} />
</FieldScope>
