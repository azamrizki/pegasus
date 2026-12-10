<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';

    export const layout = AppLayout;
</script>

<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ExistingFile, FormSchemaItem } from '@/frontend/components/form';

    import { useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import DemoFormController from '@/frontend/actions/App/Http/Controllers/DemoFormController';
    import AppHead from '@/frontend/components/app/AppHead.svelte';
    import {
        AppForm,
        CheckboxElement,
        CheckboxGroupElement,
        ComboboxElement,
        DateElement,
        DateRangeElement,
        DateTimeElement,
        EditorElement,
        FileElement,
        FormSchema,
        FormSection,
        FormTab,
        FormTabs,
        HiddenElement,
        ListElement,
        MultiSelectElement,
        NumberElement,
        ObjectElement,
        OtpElement,
        PasswordElement,
        PinElement,
        RadioGroupElement,
        SelectElement,
        SliderElement,
        StaticElement,
        SwitchElement,
        TagsElement,
        TextareaElement,
        TextElement,
        TimeElement,
        ToggleGroupElement,
    } from '@/frontend/components/form';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Icon } from '@/frontend/components/ui/icon';

    /**
     * define types
     */
    /** one row of the contacts list */
    interface Contact {
        name: string;
        email: string;
        relation: string;
    }

    /** the stored profile the big form starts from (DemoProfile::record()) */
    interface DemoRecord {
        name: string;
        email: string;
        website: string;
        age: number | null;
        bio: string;
        change_password: boolean;
        password: string;
        password_confirmation: string;
        country: string;
        city: string;
        skills: string[];
        tags: string[];
        plan: string;
        channels: string[];
        days: string[];
        newsletter: boolean;
        terms: boolean;
        experience: number;
        salary_range: number[];
        birth_date: string;
        leave_start: string;
        leave_end: string;
        meeting_time: string;
        publish_at: string;
        pin: string;
        voucher: string;
        avatar: string | null;
        attachments: string[];
        about: string;
        address: { street: string; city: string; postal_code: string };
        contacts: Contact[];
        source: string;
    }

    interface DemoWizard {
        name: string;
        email: string;
        plan: string;
        seats: number | null;
        agree: boolean;
    }

    interface Props {
        options: {
            countries: ChoiceOption[];
            cities: ChoiceOption[];
            skills: ChoiceOption[];
            plans: ChoiceOption[];
            channels: ChoiceOption[];
            days: ChoiceOption[];
            relations: ChoiceOption[];
            tagSuggestions: string[];
            attachments: ExistingFile[];
        };
        record: DemoRecord;
        memberSince: string;
        wizard: DemoWizard;
        limits: { avatarMaxKb: number; maxAttachments: number; maxSeats: number };
    }

    /**
     * define props
     */
    let { options, record, memberSince, wizard, limits }: Props = $props();

    /**
     * define initialization
     *
     * Both forms are seeded once from the props Laravel sent (a stored record, the wizard defaults); later prop
     * changes do not overwrite what the operator typed.
     */
    const { t } = useI18n();
    const form = useForm(
        DemoFormController.store(),
        untrack(() => record),
    );
    const wizardForm = useForm(
        DemoFormController.wizard(),
        untrack(() => wizard),
    );

    /**
     * define variable
     *
     * The wizard is built from data (schema mode); its summary step reads the values typed so far.
     */
    const visitOptions = { preserveScroll: true };
    const chosenPlan = $derived(options.plans.find((plan) => plan.value === wizardForm.plan)?.label ?? '—');
    const wizardSchema = $derived<FormSchemaItem[]>([
        {
            type: 'steps',
            submitLabel: t('demoForm.wizard.submit'),
            steps: [
                {
                    title: t('demoForm.wizard.steps.account'),
                    description: t('demoForm.wizard.steps.accountHint'),
                    fields: ['name', 'email'],
                    children: [
                        { type: 'text', name: 'name', label: t('demoForm.wizard.fields.name'), required: true, autocomplete: 'name' },
                        { type: 'text', inputType: 'email', name: 'email', label: t('demoForm.wizard.fields.email'), prefix: 'icon:mail', required: true, autocomplete: 'email' },
                    ],
                },
                {
                    title: t('demoForm.wizard.steps.plan'),
                    description: t('demoForm.wizard.steps.planHint'),
                    fields: ['plan', 'seats'],
                    children: [
                        { type: 'radiogroup', name: 'plan', label: t('demoForm.wizard.fields.plan'), options: options.plans, layout: 'cards', itemColumns: 3, required: true },
                        {
                            type: 'number',
                            name: 'seats',
                            label: t('demoForm.wizard.fields.seats'),
                            description: t('demoForm.wizard.hints.seats', { max: limits.maxSeats }),
                            min: 1,
                            max: limits.maxSeats,
                            required: true,
                        },
                    ],
                },
                {
                    title: t('demoForm.wizard.steps.confirm'),
                    description: t('demoForm.wizard.steps.confirmHint'),
                    fields: ['agree'],
                    children: [
                        {
                            type: 'static',
                            label: t('demoForm.wizard.summaryLabel'),
                            content: t('demoForm.wizard.summary', {
                                name: wizardForm.name || '—',
                                email: wizardForm.email || '—',
                                plan: chosenPlan,
                                seats: wizardForm.seats ?? '—',
                            }),
                        },
                        { type: 'checkbox', name: 'agree', label: t('demoForm.wizard.fields.agree'), description: t('demoForm.wizard.hints.agree') },
                    ],
                },
            ],
        },
    ]);
</script>

<AppHead title={t('demoForm.title')} />

<div class="demo-form-page">
    <div class="demo-form-heading">
        <h1 class="demo-form-title">{t('demoForm.title')}</h1>
        <p class="demo-form-subtitle">{t('demoForm.description')}</p>
    </div>

    <Card class="demo-form-card">
        <CardHeader>
            <CardTitle class="demo-form-card-title">
                <Icon name="tabler:user-edit" />
                {t('demoForm.profile.title')}
            </CardTitle>
            <CardDescription>{t('demoForm.profile.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AppForm {form} options={visitOptions} saveShortcut confirmLeave autocomplete="off">
                <FormTabs>
                    <FormTab value="basic" label={t('demoForm.tabs.basic')} icon="user" fields={['name', 'email', 'website', 'age', 'bio', 'change_password', 'password']}>
                        <FormSection title={t('demoForm.sections.identity')} description={t('demoForm.sections.identityHint')}>
                            <StaticElement label={t('demoForm.fields.memberSince')} content={memberSince} />
                            <StaticElement label={t('demoForm.fields.status')}>
                                <Badge variant="outline" class="demo-form-status">{t('demoForm.statusDemo')}</Badge>
                            </StaticElement>
                            <TextElement name="name" label={t('demoForm.fields.name')} maxlength={100} counter autocomplete="name" required />
                            <TextElement name="email" type="email" label={t('demoForm.fields.email')} prefix="icon:mail" autocomplete="email" required />
                            <TextElement name="website" type="url" label={t('demoForm.fields.website')} prefix="icon:globe" placeholder="https://" />
                            <NumberElement name="age" label={t('demoForm.fields.age')} min={18} max={120} suffix={t('demoForm.units.years')} required />
                            <!-- Vueform columns: the label beside the control from md, the control 8 of the 12 columns left from lg -->
                            <TextareaElement
                                name="bio"
                                label={t('demoForm.fields.bio')}
                                rows={3}
                                maxlength={500}
                                counter
                                info={t('demoForm.hints.bio')}
                                columns={{ label: { default: 12, md: 3 }, wrapper: { default: 12, lg: 8 } }}
                            />
                        </FormSection>
                        <FormSection title={t('demoForm.sections.security')} separated>
                            <SwitchElement name="change_password" label={t('demoForm.fields.changePassword')} description={t('demoForm.hints.changePassword')} />
                            <PasswordElement
                                name="password"
                                label={t('demoForm.fields.password')}
                                autocomplete="new-password"
                                required
                                showIf={(values) => values.change_password === true}
                            />
                            <PasswordElement
                                name="password_confirmation"
                                label={t('demoForm.fields.passwordConfirmation')}
                                autocomplete="new-password"
                                required
                                showIf={(values) => values.change_password === true}
                            />
                        </FormSection>
                    </FormTab>

                    <FormTab
                        value="choices"
                        label={t('demoForm.tabs.choices')}
                        icon="list-filter"
                        fields={['country', 'city', 'skills', 'tags', 'plan', 'channels', 'days', 'newsletter', 'terms', 'experience', 'salary_range']}
                    >
                        <SelectElement name="country" label={t('demoForm.fields.country')} options={options.countries} placeholder={t('demoForm.placeholders.country')} required />
                        <ComboboxElement name="city" label={t('demoForm.fields.city')} options={options.cities} placeholder={t('demoForm.placeholders.city')} clearable required />
                        <MultiSelectElement name="skills" label={t('demoForm.fields.skills')} options={options.skills} max={5} placeholder={t('demoForm.placeholders.skills')} required />
                        <TagsElement name="tags" label={t('demoForm.fields.tags')} suggestions={options.tagSuggestions} max={8} lowercase placeholder={t('demoForm.placeholders.tags')} />
                        <RadioGroupElement name="plan" label={t('demoForm.fields.plan')} options={options.plans} layout="cards" itemColumns={3} required />
                        <CheckboxGroupElement name="channels" label={t('demoForm.fields.channels')} options={options.channels} layout="row" columns="auto" required />
                        <ToggleGroupElement name="days" label={t('demoForm.fields.days')} options={options.days} multiple variant="outline" spacing={0} required />
                        <SliderElement
                            name="experience"
                            label={t('demoForm.fields.experience')}
                            min={0}
                            max={40}
                            showValue
                            format={(value) => t('demoForm.units.yearsCount', { count: value })}
                        />
                        <SliderElement
                            name="salary_range"
                            label={t('demoForm.fields.salaryRange')}
                            range
                            min={0}
                            max={100}
                            step={5}
                            showValue
                            format={(value) => t('demoForm.units.million', { value })}
                        />
                        <SwitchElement name="newsletter" label={t('demoForm.fields.newsletter')} description={t('demoForm.hints.newsletter')} />
                        <CheckboxElement name="terms" label={t('demoForm.fields.terms')} description={t('demoForm.hints.terms')} required />
                    </FormTab>

                    <FormTab
                        value="dates"
                        label={t('demoForm.tabs.dates')}
                        icon="calendar"
                        fields={['birth_date', 'leave_start', 'leave_end', 'meeting_time', 'publish_at', 'pin', 'voucher']}
                    >
                        <DateElement name="birth_date" label={t('demoForm.fields.birthDate')} info={t('demoForm.hints.birthDate')} required />
                        <DateRangeElement name="leave_start" endName="leave_end" label={t('demoForm.fields.leave')} description={t('demoForm.hints.leave')} />
                        <TimeElement name="meeting_time" label={t('demoForm.fields.meetingTime')} minuteStep={15} required />
                        <DateTimeElement name="publish_at" label={t('demoForm.fields.publishAt')} minuteStep={30} required />
                        <PinElement name="pin" label={t('demoForm.fields.pin')} description={t('demoForm.hints.pin')} required />
                        <OtpElement name="voucher" label={t('demoForm.fields.voucher')} description={t('demoForm.hints.voucher')} length={8} pattern="alphanumeric" separator />
                    </FormTab>

                    <FormTab value="files" label={t('demoForm.tabs.files')} icon="paperclip" fields={['avatar', 'attachments', 'about']}>
                        <FileElement name="avatar" label={t('demoForm.fields.avatar')} accept="image/*" maxSize={limits.avatarMaxKb} description={t('demoForm.hints.avatar')} columns="auto" />
                        <FileElement
                            name="attachments"
                            label={t('demoForm.fields.attachments')}
                            multiple
                            maxFiles={limits.maxAttachments}
                            accept=".pdf,image/*"
                            maxSize={5120}
                            existing={options.attachments}
                            description={t('demoForm.hints.attachments')}
                            columns="auto"
                        />
                        <EditorElement name="about" label={t('demoForm.fields.about')} placeholder={t('demoForm.placeholders.about')} maxlength={2000} description={t('demoForm.hints.about')} required />
                    </FormTab>

                    <FormTab value="structure" label={t('demoForm.tabs.structure')} icon="layers" fields={['address', 'contacts']}>
                        <ObjectElement name="address" label={t('demoForm.fields.address')} description={t('demoForm.hints.address')}>
                            <!-- fixed sizes per breakpoint instead of the system columns -->
                            <TextElement name="street" label={t('demoForm.fields.street')} columns={{ default: 12, md: 6 }} required />
                            <TextElement name="postal_code" label={t('demoForm.fields.postalCode')} maxlength={5} columns={{ default: 12, sm: 4, md: 2 }} />
                            <TextElement name="city" label={t('demoForm.fields.addressCity')} columns={{ default: 12, sm: 8, md: 4 }} required />
                        </ObjectElement>
                        <ListElement
                            name="contacts"
                            label={t('demoForm.fields.contacts')}
                            description={t('demoForm.hints.contacts')}
                            newItem={() => ({ name: '', email: '', relation: 'friend' })}
                            min={1}
                            max={5}
                            sortable
                            required
                            addLabel={t('demoForm.addContact')}
                        >
                            {#snippet item({ index })}
                                <TextElement name="name" label={t('demoForm.fields.contactNumber', { number: index + 1 })} required />
                                <TextElement name="email" type="email" label={t('demoForm.fields.contactEmail')} required />
                                <SelectElement name="relation" label={t('demoForm.fields.relation')} options={options.relations} required />
                            {/snippet}
                        </ListElement>
                        <HiddenElement name="source" value="demo" />
                    </FormTab>
                </FormTabs>
            </AppForm>
        </CardContent>
    </Card>

    <Card class="demo-form-card">
        <CardHeader>
            <CardTitle class="demo-form-card-title">
                <Icon name="tabler:list-numbers" />
                {t('demoForm.wizard.title')}
            </CardTitle>
            <CardDescription>{t('demoForm.wizard.description')}</CardDescription>
        </CardHeader>
        <CardContent>
            <AppForm form={wizardForm} options={visitOptions} actions={null} autocomplete="off">
                <FormSchema items={wizardSchema} />
            </AppForm>
        </CardContent>
    </Card>
</div>
