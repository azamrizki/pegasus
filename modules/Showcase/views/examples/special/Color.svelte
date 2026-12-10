<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { ColorElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ brand_color: '#2563eb', tag_color: null });
</script>

<FieldScope value={values}>
    <ColorElement name="brand_color" label={t('showcase.form.fields.brandColor')} required />
    <ColorElement name="tag_color" label={t('showcase.form.fields.tagColor')} swatches={['#ef4444', '#f59e0b', '#10b981', '#3b82f6', '#8b5cf6']} />
</FieldScope>
