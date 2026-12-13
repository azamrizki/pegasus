<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption, ExistingFile } from '@/frontend/components/form';

    import { useForm } from '@inertiajs/svelte';
    import { untrack } from 'svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import ShowcaseFormController from '@/frontend/wayfinder/actions/Modules/Showcase/Http/Controllers/ShowcaseFormController';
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

    /**
     * define types
     */
    /** one row of the contacts list */
    interface Contact {
        name: string;
        email: string;
        relation: string;
    }

    /** the stored profile the form starts from (ShowcaseProfile::record()) */
    interface ProfileRecord {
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
        record: ProfileRecord;
        memberSince: string;
        limits: { avatarMaxKb: number; maxAttachments: number };
    }

    /**
     * define props
     */
    let { options, record, memberSince, limits }: Props = $props();

    /**
     * define initialization
     *
     * The form is seeded once from the record Laravel sent; later prop changes do not overwrite what the operator
     * typed.
     */
    const { t } = useI18n();
    const form = useForm(
        ShowcaseFormController.store(),
        untrack(() => record),
    );

    /**
     * define variable
     */
    const visitOptions = { preserveScroll: true };
</script>

<AppForm {form} options={visitOptions} saveShortcut confirmLeave autocomplete="off">
    <FormTabs>
        <FormTab value="basic" label={t('showcase.form.tabs.basic')} icon="user" fields={['name', 'email', 'website', 'age', 'bio', 'change_password', 'password']}>
            <FormSection title={t('showcase.form.sections.identity')} description={t('showcase.form.sections.identityHint')}>
                <StaticElement label={t('showcase.form.fields.memberSince')} content={memberSince} />
                <StaticElement label={t('showcase.form.fields.status')}>
                    <Badge variant="outline" class="showcase-status">{t('showcase.form.statusDemo')}</Badge>
                </StaticElement>
                <TextElement name="name" label={t('showcase.form.fields.name')} maxlength={100} counter autocomplete="name" required />
                <TextElement name="email" type="email" label={t('showcase.form.fields.email')} prefix="icon:mail" autocomplete="email" required />
                <TextElement name="website" type="url" label={t('showcase.form.fields.website')} prefix="icon:globe" placeholder="https://" />
                <NumberElement name="age" label={t('showcase.form.fields.age')} min={18} max={120} suffix={t('showcase.form.units.years')} required />
                <!-- Vueform columns: the label beside the control from md, the control 8 of the 12 columns left from lg -->
                <TextareaElement
                    name="bio"
                    label={t('showcase.form.fields.bio')}
                    rows={3}
                    maxlength={500}
                    counter
                    info={t('showcase.form.hints.bio')}
                    columns={{ label: { default: 12, md: 3 }, wrapper: { default: 12, lg: 8 } }}
                />
            </FormSection>
            <FormSection title={t('showcase.form.sections.security')} separated>
                <SwitchElement name="change_password" label={t('showcase.form.fields.changePassword')} description={t('showcase.form.hints.changePassword')} />
                <PasswordElement
                    name="password"
                    label={t('showcase.form.fields.password')}
                    autocomplete="new-password"
                    required
                    showIf={(values) => values.change_password === true}
                />
                <PasswordElement
                    name="password_confirmation"
                    label={t('showcase.form.fields.passwordConfirmation')}
                    autocomplete="new-password"
                    required
                    showIf={(values) => values.change_password === true}
                />
            </FormSection>
        </FormTab>

        <FormTab
            value="choices"
            label={t('showcase.form.tabs.choices')}
            icon="list-filter"
            fields={['country', 'city', 'skills', 'tags', 'plan', 'channels', 'days', 'newsletter', 'terms', 'experience', 'salary_range']}
        >
            <SelectElement name="country" label={t('showcase.form.fields.country')} options={options.countries} placeholder={t('showcase.form.placeholders.country')} required />
            <ComboboxElement name="city" label={t('showcase.form.fields.city')} options={options.cities} placeholder={t('showcase.form.placeholders.city')} clearable required />
            <MultiSelectElement name="skills" label={t('showcase.form.fields.skills')} options={options.skills} max={5} placeholder={t('showcase.form.placeholders.skills')} required />
            <TagsElement name="tags" label={t('showcase.form.fields.tags')} suggestions={options.tagSuggestions} max={8} lowercase placeholder={t('showcase.form.placeholders.tags')} />
            <RadioGroupElement name="plan" label={t('showcase.form.fields.plan')} options={options.plans} layout="cards" itemColumns={3} required />
            <CheckboxGroupElement name="channels" label={t('showcase.form.fields.channels')} options={options.channels} layout="row" columns="auto" required />
            <ToggleGroupElement name="days" label={t('showcase.form.fields.days')} options={options.days} multiple variant="outline" spacing={0} required />
            <SliderElement
                name="experience"
                label={t('showcase.form.fields.experience')}
                min={0}
                max={40}
                showValue
                format={(value) => t('showcase.form.units.yearsCount', { count: value })}
            />
            <SliderElement
                name="salary_range"
                label={t('showcase.form.fields.salaryRange')}
                range
                min={0}
                max={100}
                step={5}
                showValue
                format={(value) => t('showcase.form.units.million', { value })}
            />
            <SwitchElement name="newsletter" label={t('showcase.form.fields.newsletter')} description={t('showcase.form.hints.newsletter')} />
            <CheckboxElement name="terms" label={t('showcase.form.fields.terms')} description={t('showcase.form.hints.terms')} required />
        </FormTab>

        <FormTab
            value="dates"
            label={t('showcase.form.tabs.dates')}
            icon="calendar"
            fields={['birth_date', 'leave_start', 'leave_end', 'meeting_time', 'publish_at', 'pin', 'voucher']}
        >
            <DateElement name="birth_date" label={t('showcase.form.fields.birthDate')} info={t('showcase.form.hints.birthDate')} required />
            <DateRangeElement name="leave_start" endName="leave_end" label={t('showcase.form.fields.leave')} description={t('showcase.form.hints.leave')} />
            <TimeElement name="meeting_time" label={t('showcase.form.fields.meetingTime')} minuteStep={15} required />
            <DateTimeElement name="publish_at" label={t('showcase.form.fields.publishAt')} minuteStep={30} required />
            <PinElement name="pin" label={t('showcase.form.fields.pin')} description={t('showcase.form.hints.pin')} required />
            <OtpElement name="voucher" label={t('showcase.form.fields.voucher')} description={t('showcase.form.hints.voucher')} length={8} pattern="alphanumeric" separator />
        </FormTab>

        <FormTab value="files" label={t('showcase.form.tabs.files')} icon="paperclip" fields={['avatar', 'attachments', 'about']}>
            <FileElement name="avatar" label={t('showcase.form.fields.avatar')} accept="image/*" maxSize={limits.avatarMaxKb} description={t('showcase.form.hints.avatar')} columns="auto" />
            <FileElement
                name="attachments"
                label={t('showcase.form.fields.attachments')}
                multiple
                maxFiles={limits.maxAttachments}
                accept=".pdf,image/*"
                maxSize={5120}
                existing={options.attachments}
                description={t('showcase.form.hints.attachments')}
                columns="auto"
            />
            <EditorElement name="about" label={t('showcase.form.fields.about')} placeholder={t('showcase.form.placeholders.about')} maxlength={2000} description={t('showcase.form.hints.about')} required />
        </FormTab>

        <FormTab value="structure" label={t('showcase.form.tabs.structure')} icon="layers" fields={['address', 'contacts']}>
            <ObjectElement name="address" label={t('showcase.form.fields.address')} description={t('showcase.form.hints.address')}>
                <!-- fixed sizes per breakpoint instead of the system columns -->
                <TextElement name="street" label={t('showcase.form.fields.street')} columns={{ default: 12, md: 6 }} required />
                <TextElement name="postal_code" label={t('showcase.form.fields.postalCode')} maxlength={5} columns={{ default: 12, sm: 4, md: 2 }} />
                <TextElement name="city" label={t('showcase.form.fields.addressCity')} columns={{ default: 12, sm: 8, md: 4 }} required />
            </ObjectElement>
            <ListElement
                name="contacts"
                label={t('showcase.form.fields.contacts')}
                description={t('showcase.form.hints.contacts')}
                newItem={() => ({ name: '', email: '', relation: 'friend' })}
                min={1}
                max={5}
                sortable
                required
                addLabel={t('showcase.form.addContact')}
            >
                {#snippet item({ index })}
                    <TextElement name="name" label={t('showcase.form.fields.contactNumber', { number: index + 1 })} required />
                    <TextElement name="email" type="email" label={t('showcase.form.fields.contactEmail')} required />
                    <SelectElement name="relation" label={t('showcase.form.fields.relation')} options={options.relations} required />
                {/snippet}
            </ListElement>
            <HiddenElement name="source" value="showcase" />
        </FormTab>
    </FormTabs>
</AppForm>
