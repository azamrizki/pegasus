<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ name: '', email: '', website: '', search: '' });
</script>

<FieldScope value={values}>
    <TextElement name="name" label={t('showcase.form.fields.name')} autocomplete="name" required />
    <TextElement name="email" type="email" label={t('showcase.form.fields.email')} prefix="icon:mail" placeholder="ayu@example.com" />
    <TextElement name="website" type="url" label={t('showcase.form.fields.website')} prefix="icon:globe" placeholder="https://" />
    <TextElement name="search" type="search" label={t('showcase.form.fields.search')} prefix="icon:search" placeholder={t('table.search')} />
</FieldScope>
