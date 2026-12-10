<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, TextareaElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ bio: '' });
</script>

<FieldScope value={values}>
    <TextareaElement name="bio" label={t('showcase.form.fields.bio')} rows={3} maxlength={500} counter description={t('showcase.form.hints.bio')} />
</FieldScope>
