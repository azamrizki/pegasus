<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, IconElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ icon: 'tabler:users', alert_icon: '' });
</script>

<FieldScope value={values}>
    <IconElement name="icon" label={t('showcase.form.fields.icon')} placeholder="tabler:users" />
    <IconElement name="alert_icon" label={t('showcase.form.fields.alertIcon')} fallback="tabler:alert-triangle" tone="destructive" />
</FieldScope>
