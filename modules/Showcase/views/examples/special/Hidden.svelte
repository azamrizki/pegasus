<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, HiddenElement, StaticElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state<Record<string, unknown>>({});
</script>

<FieldScope value={values}>
    <HiddenElement name="source" value="showcase" />
    <StaticElement label={t('showcase.form.fields.source')} content={String(values.source ?? '—')} description={t('showcase.form.hints.hidden')} />
</FieldScope>
