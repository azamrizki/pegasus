<script lang="ts">
    /**
     * define import
     */
    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseFormController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseFormController';
    import { AppForm, CheckboxElement, FormStep, FormSteps, NumberElement, RadioGroupElement, StaticElement, TextElement } from '@/frontend/components/form';

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(ShowcaseFormController.wizard(), { name: '', email: '', plan: 'pro', seats: 5, agree: false });

    /**
     * define variable
     *
     * MAX_SEATS mirrors WizardShowcaseRequest::MAX_SEATS: the server still decides.
     */
    const MAX_SEATS = 50;
    const plans = $derived(
        ['free', 'pro', 'team'].map((plan) => ({
            value: plan,
            label: t(`showcase.form.plans.${plan}.label`),
            description: t(`showcase.form.plans.${plan}.description`),
        })),
    );
    const summary = $derived(
        t('showcase.form.wizard.summary', {
            name: form.name || '—',
            email: form.email || '—',
            plan: plans.find((plan) => plan.value === form.plan)?.label ?? '—',
            seats: form.seats ?? '—',
        }),
    );
</script>

<AppForm {form} options={{ preserveScroll: true }} actions={null} autocomplete="off">
    <FormSteps submitLabel={t('showcase.form.wizard.submit')}>
        <FormStep title={t('showcase.form.wizard.steps.account')} description={t('showcase.form.wizard.steps.accountHint')} fields={['name', 'email']}>
            <TextElement name="name" label={t('showcase.form.wizard.fields.name')} autocomplete="name" required />
            <TextElement name="email" type="email" label={t('showcase.form.wizard.fields.email')} prefix="icon:mail" autocomplete="email" required />
        </FormStep>
        <FormStep title={t('showcase.form.wizard.steps.plan')} description={t('showcase.form.wizard.steps.planHint')} fields={['plan', 'seats']}>
            <RadioGroupElement name="plan" label={t('showcase.form.wizard.fields.plan')} options={plans} layout="cards" itemColumns={3} required />
            <NumberElement name="seats" label={t('showcase.form.wizard.fields.seats')} description={t('showcase.form.wizard.hints.seats', { max: MAX_SEATS })} min={1} max={MAX_SEATS} required />
        </FormStep>
        <FormStep title={t('showcase.form.wizard.steps.confirm')} description={t('showcase.form.wizard.steps.confirmHint')} fields={['agree']}>
            <StaticElement label={t('showcase.form.wizard.summaryLabel')} content={summary} />
            <CheckboxElement name="agree" label={t('showcase.form.wizard.fields.agree')} description={t('showcase.form.wizard.hints.agree')} />
        </FormStep>
    </FormSteps>
</AppForm>
