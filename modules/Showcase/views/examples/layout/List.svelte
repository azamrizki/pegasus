<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, ListElement, SelectElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ contacts: [{ name: 'Rizky Pratama', email: 'rizky@example.com', relation: 'colleague' }] });
    const relations = $derived(['family', 'friend', 'colleague'].map((value) => ({ value, label: t(`showcase.form.relations.${value}`) })));
</script>

<FieldScope value={values}>
    <ListElement
        name="contacts"
        label={t('showcase.form.fields.contacts')}
        description={t('showcase.form.hints.contacts')}
        newItem={() => ({ name: '', email: '', relation: 'friend' })}
        min={1}
        max={5}
        sortable
        addLabel={t('showcase.form.addContact')}
    >
        {#snippet item({ index })}
            <TextElement name="name" label={t('showcase.form.fields.contactNumber', { number: index + 1 })} required />
            <TextElement name="email" type="email" label={t('showcase.form.fields.contactEmail')} />
            <SelectElement name="relation" label={t('showcase.form.fields.relation')} options={relations} />
        {/snippet}
    </ListElement>
</FieldScope>
