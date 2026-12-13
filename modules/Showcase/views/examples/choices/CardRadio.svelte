<script lang="ts">
    /**
     * define import
     */
    import { useI18n } from '@/frontend/composables/useI18n';

    import { CardRadioElement, FieldScope } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    const values = $state({ plan: 'pro' });
    const plans = $derived([
        { value: 'free', label: t('showcase.form.plans.free.label'), description: t('showcase.form.plans.free.description'), icon: 'tabler:user' },
        { value: 'pro', label: t('showcase.form.plans.pro.label'), description: t('showcase.form.plans.pro.description'), icon: 'tabler:star', badge: t('showcase.form.options.popular') },
        { value: 'team', label: t('showcase.form.plans.team.label'), description: t('showcase.form.plans.team.description'), icon: 'tabler:users' },
    ]);
</script>

<FieldScope value={values}>
    <CardRadioElement name="plan" label={t('showcase.form.fields.plan')} options={plans} itemColumns={3} required />
</FieldScope>
