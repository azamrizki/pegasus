<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { CardCheckboxElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ channels: ['email'] });
    const channels = $derived([
        { value: 'email', label: t('showcase.form.channels.email'), description: t('showcase.form.hints.channelEmail'), icon: 'tabler:mail' },
        { value: 'sms', label: t('showcase.form.channels.sms'), description: t('showcase.form.hints.channelSms'), icon: 'tabler:device-mobile' },
        { value: 'push', label: t('showcase.form.channels.push'), description: t('showcase.form.hints.channelPush'), icon: 'tabler:bell', badge: t('showcase.form.options.new') },
    ]);
</script>

<FieldScope value={values}>
    <CardCheckboxElement name="channels" label={t('showcase.form.fields.channels')} description={t('showcase.form.hints.maxTwo')} options={channels} itemColumns={3} max={2} />
</FieldScope>
