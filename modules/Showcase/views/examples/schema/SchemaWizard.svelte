<script lang="ts">
    /**
     * define import
     */
    import type { FormSchemaItem } from '@/frontend/components/form';

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseFormController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseFormController';
    import { AppForm, FormSchema } from '@/frontend/components/form';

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
    const schema = $derived<FormSchemaItem[]>([
        {
            type: 'steps',
            submitLabel: t('showcase.form.wizard.submit'),
            steps: [
                {
                    title: t('showcase.form.wizard.steps.account'),
                    description: t('showcase.form.wizard.steps.accountHint'),
                    fields: ['name', 'email'],
                    children: [
                        { type: 'text', name: 'name', label: t('showcase.form.wizard.fields.name'), required: true, autocomplete: 'name' },
                        { type: 'text', inputType: 'email', name: 'email', label: t('showcase.form.wizard.fields.email'), prefix: 'icon:mail', required: true, autocomplete: 'email' },
                    ],
                },
                {
                    title: t('showcase.form.wizard.steps.plan'),
                    description: t('showcase.form.wizard.steps.planHint'),
                    fields: ['plan', 'seats'],
                    children: [
                        { type: 'radiogroup', name: 'plan', label: t('showcase.form.wizard.fields.plan'), options: plans, layout: 'cards', itemColumns: 3, required: true },
                        {
                            type: 'number',
                            name: 'seats',
                            label: t('showcase.form.wizard.fields.seats'),
                            description: t('showcase.form.wizard.hints.seats', { max: MAX_SEATS }),
                            min: 1,
                            max: MAX_SEATS,
                            required: true,
                        },
                    ],
                },
                {
                    title: t('showcase.form.wizard.steps.confirm'),
                    description: t('showcase.form.wizard.steps.confirmHint'),
                    fields: ['agree'],
                    children: [
                        { type: 'static', label: t('showcase.form.wizard.summaryLabel'), content: summary },
                        { type: 'checkbox', name: 'agree', label: t('showcase.form.wizard.fields.agree'), description: t('showcase.form.wizard.hints.agree') },
                    ],
                },
            ],
        },
    ]);
</script>

<AppForm {form} options={{ preserveScroll: true }} actions={null} autocomplete="off">
    <FormSchema items={schema} />
</AppForm>
