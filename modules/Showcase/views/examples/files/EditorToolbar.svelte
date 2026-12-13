<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { EditorElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ notes: '' });
</script>

<FieldScope value={values}>
    <EditorElement name="notes" label={t('showcase.form.fields.notes')} toolbar={['bold', 'italic', 'bulletList', 'link']} minHeight="6rem" />
</FieldScope>
