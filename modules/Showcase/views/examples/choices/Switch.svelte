<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, SwitchElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ notify_email: true, notify_push: false });
</script>

<FieldScope value={values}>
    <SwitchElement name="notify_email" label={t('showcase.form.fields.notifyEmail')} description={t('showcase.form.hints.notifyEmail')} />
    <SwitchElement name="notify_push" label={t('showcase.form.fields.notifyPush')} size="sm" />
</FieldScope>
