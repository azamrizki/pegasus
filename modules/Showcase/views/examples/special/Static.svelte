<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, StaticElement } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({});
</script>

<FieldScope value={values}>
    <StaticElement label={t('showcase.form.fields.username')} value="ayu.lestari" />
    <StaticElement label={t('showcase.form.fields.memberSince')} content="2024-03-18 10:24:00" />
    <StaticElement label={t('showcase.form.fields.status')}>
        <Badge variant="outline">{t('common.active')}</Badge>
    </StaticElement>
</FieldScope>
