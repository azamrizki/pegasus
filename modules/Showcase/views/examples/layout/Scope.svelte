<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';
    import { useToast } from '@/frontend/composables/useToast';

    import { FieldScope, SelectElement, SwitchElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const toast = useToast();

    /**
     * define variable
     *
     * No form and nothing sent: the elements write into this object and `onchange` reacts (reload a list, save a
     * preference). The same elements as in a form, laid out in one row with `layout="inline"`.
     */
    const filter = $state({ search: '', status: '', archived: false });
    const statuses = $derived([
        { value: 'active', label: t('common.active') },
        { value: 'inactive', label: t('common.inactive') },
    ]);

    /**
     * one filter changed
     */
    function changed(name: string, value: unknown) {
        toast.info(t('showcase.form.flash.changed', { name, value: JSON.stringify(value) }));
    }
</script>

<FieldScope value={filter} layout="inline" onchange={changed}>
    <TextElement name="search" type="search" prefix="icon:search" placeholder={t('table.search')} ariaLabel={t('table.search')} />
    <SelectElement name="status" options={statuses} emptyLabel={t('common.placeholderAll')} ariaLabel={t('common.status')} />
    <SwitchElement name="archived" label={t('common.archived')} />
</FieldScope>
