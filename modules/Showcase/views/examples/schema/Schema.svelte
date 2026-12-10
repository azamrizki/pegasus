<script lang="ts">
    /**
     * define import
     */
    import type { FormSchemaItem } from '@/frontend/components/form';

    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, FormSchema } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The same form as markup, written as data: a page constant here, or a prop sent by Laravel. `type` picks the
     * element (`inputType` is the input type of a text field); sections, objects and lists hold `children` / `item`.
     */
    const values = $state({ name: '', email: '', newsletter: true, address: { street: '', city: '' }, tags: [] });
    const schema = $derived<FormSchemaItem[]>([
        {
            type: 'section',
            title: t('showcase.form.sections.identity'),
            children: [
                { type: 'text', name: 'name', label: t('showcase.form.fields.name'), required: true },
                { type: 'text', inputType: 'email', name: 'email', label: t('showcase.form.fields.email'), prefix: 'icon:mail' },
                { type: 'switch', name: 'newsletter', label: t('showcase.form.fields.newsletter') },
            ],
        },
        {
            type: 'object',
            name: 'address',
            label: t('showcase.form.fields.address'),
            children: [
                { type: 'text', name: 'street', label: t('showcase.form.fields.street') },
                { type: 'text', name: 'city', label: t('showcase.form.fields.addressCity') },
            ],
        },
        { type: 'tags', name: 'tags', label: t('showcase.form.fields.tags'), placeholder: t('showcase.form.placeholders.tags') },
    ]);
</script>

<FieldScope value={values}>
    <FormSchema items={schema} />
</FieldScope>
