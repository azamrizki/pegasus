<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, TagsElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ tags: ['remote'], ips: [] });
</script>

<FieldScope value={values}>
    <TagsElement name="tags" label={t('showcase.form.fields.tags')} suggestions={['remote', 'mentor', 'open-source', 'speaker']} max={8} lowercase placeholder={t('showcase.form.placeholders.tags')} />
    <TagsElement name="ips" label={t('showcase.form.fields.ips')} separators={[',', ' ', ';']} placeholder="10.0.0.1, 192.168.1.0/24" description={t('showcase.form.hints.ips')} />
</FieldScope>
