<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { FieldScope, RadioGroupElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ plan: 'pro', channel: 'email' });
    const plans = $derived(
        ['free', 'pro', 'team'].map((plan) => ({
            value: plan,
            label: t(`showcase.form.plans.${plan}.label`),
            description: t(`showcase.form.plans.${plan}.description`),
        })),
    );
    const channels = $derived(['email', 'sms', 'push'].map((channel) => ({ value: channel, label: t(`showcase.form.channels.${channel}`) })));
</script>

<FieldScope value={values}>
    <RadioGroupElement name="plan" label={t('showcase.form.fields.plan')} options={plans} layout="cards" itemColumns={3} required />
    <RadioGroupElement name="channel" label={t('showcase.form.fields.channel')} options={channels} layout="row" />
</FieldScope>
