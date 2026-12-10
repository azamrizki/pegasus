<!--
@component
OperatorFields — the fields shared by the create and edit forms, rendered inside the page's `<AppForm>`.
Without `operator` the username and password are required; with it the username is read-only and the blocked switch
(and, while it is on, the reason) is shown. The values live in the page's `useForm()` store.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { ChoiceOption } from '@/frontend/components/form';
    import type { EditableOperator, OperatorFormOptions } from './types';

    import { useField } from '@/frontend/components/form';
    import { useI18n } from '@/frontend/composables/useI18n';

    import {
        PasswordElement,
        PermissionMatrix,
        SelectElement,
        StaticElement,
        SwitchElement,
        TextareaElement,
        TextElement,
    } from '@/frontend/components/form';
    import { Field, FieldDescription } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';

    /**
     * define types
     */
    interface Props extends OperatorFormOptions {
        operator?: EditableOperator;
    }

    /**
     * define props
     */
    let { roles, permissions, modules, operator }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define injection
     *
     * The matrix is not a form element: bind it to the `permissions` value of the form by hand.
     */
    const permissionField = useField<string[]>(() => 'permissions');

    /**
     * define variable
     */
    const roleOptions = $derived<ChoiceOption[]>(roles.map((role) => ({ value: role.name, label: role.name })));
    const blockedHint = $derived(
        operator ? `${t('operator.fields.blockedHint')} ${t('operator.fields.loginAttempt', { count: operator.login_attempt })}` : undefined,
    );
</script>

<SelectElement name="role" label={t('operator.fields.role')} options={roleOptions} placeholder={t('common.placeholderSelect')} span="half" />

{#if operator}
    <StaticElement label={t('operator.fields.username')} span="half">
        <Input value={operator.username} aria-label={t('operator.fields.username')} disabled />
    </StaticElement>
{:else}
    <TextElement name="username" label={t('operator.fields.username')} placeholder={t('operator.fields.usernamePlaceholder')} autocomplete="off" span="half" required />
{/if}

<PasswordElement
    name="password"
    label={t(operator ? 'operator.fields.passwordNew' : 'operator.fields.password')}
    placeholder={t(operator ? 'operator.fields.passwordNewPlaceholder' : 'operator.fields.passwordPlaceholder')}
    autocomplete="new-password"
    span="half"
    required={!operator}
/>

<TextElement name="fullname" label={t('operator.fields.fullname')} placeholder={t('operator.fields.fullnamePlaceholder')} span="half" />

<TextElement name="email" type="email" label={t('operator.fields.email')} placeholder={t('operator.fields.emailPlaceholder')} span="half" />

<TextElement name="phone" label={t('operator.fields.phone')} placeholder={t('operator.fields.phonePlaceholder')} span="half" />

<SwitchElement name="active" label={t('common.active')} span="half" />

{#if operator}
    <SwitchElement name="blocked" label={t('operator.fields.blocked')} description={blockedHint} span="half" />

    <TextareaElement
        name="blocked_reason"
        label={t('operator.fields.blockedReason')}
        placeholder={t('operator.fields.blockedReasonPlaceholder')}
        showIf={(values) => values.blocked === true}
    />
{/if}

<Field>
    <PermissionMatrix
        name="permissions"
        label={t('operator.fields.permissions')}
        items={permissions}
        {modules}
        bind:value={permissionField.value}
        disabled={permissionField.disabled}
        error={permissionField.error}
    />
    <FieldDescription>{t('operator.fields.permissionsHint')}</FieldDescription>
</Field>
