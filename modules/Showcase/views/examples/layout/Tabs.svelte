<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, FormTab, FormTabs, ObjectElement, SwitchElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ name: '', email: '', address: { street: '', city: '' }, notify_email: true });
</script>

<FieldScope value={values}>
    <FormTabs>
        <FormTab value="account" label={t('showcase.form.tabs.account')} icon="user" fields={['name', 'email']}>
            <TextElement name="name" label={t('showcase.form.fields.name')} required />
            <TextElement name="email" type="email" label={t('showcase.form.fields.email')} required />
        </FormTab>
        <FormTab value="address" label={t('showcase.form.fields.address')} icon="map" fields={['address']}>
            <ObjectElement name="address">
                <TextElement name="street" label={t('showcase.form.fields.street')} />
                <TextElement name="city" label={t('showcase.form.fields.addressCity')} />
            </ObjectElement>
        </FormTab>
        <FormTab value="notifications" label={t('showcase.form.tabs.notifications')} icon="bell">
            <SwitchElement name="notify_email" label={t('showcase.form.fields.notifyEmail')} />
        </FormTab>
    </FormTabs>
</FieldScope>
