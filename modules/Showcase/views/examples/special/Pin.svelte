<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import { FieldScope, PinElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     */
    const values = $state({ pin: '' });
</script>

<FieldScope value={values}>
    <PinElement name="pin" label={t('showcase.form.fields.pin')} description={t('showcase.form.hints.pinComplete')} onComplete={() => toast.info(t('showcase.form.flash.pinComplete'))} />
</FieldScope>
