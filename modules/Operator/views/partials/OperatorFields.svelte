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

    import { useI18n } from '@/frontend/composables/useI18n';

    import {
        PasswordElement,
        PermissionMatrixElement,
        SelectElement,
        StaticElement,
        SwitchElement,
        TextareaElement,
        TextElement,
    } from '@/frontend/components/form';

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
     * define variable
     */
    const roleOptions = $derived<ChoiceOption[]>(roles.map((role) => ({ value: role.name, label: role.name })));
    const blockedHint = $derived(
        operator ? `${t('operator.fields.blockedHint')} ${t('operator.fields.loginAttempt', { count: operator.login_attempt })}` : undefined,
    );
</script>

<SelectElement name="role" label={t('operator.fields.role')} options={roleOptions} placeholder={t('common.placeholderSelect')} />

{#if operator}
    <StaticElement label={t('operator.fields.username')} value={operator.username} />
{:else}
    <TextElement name="username" label={t('operator.fields.username')} placeholder={t('operator.fields.usernamePlaceholder')} autocomplete="off" required />
{/if}

<PasswordElement
    name="password"
    label={t(operator ? 'operator.fields.passwordNew' : 'operator.fields.password')}
    placeholder={t(operator ? 'operator.fields.passwordNewPlaceholder' : 'operator.fields.passwordPlaceholder')}
    autocomplete="new-password"
    required={!operator}
/>

<TextElement name="fullname" label={t('operator.fields.fullname')} placeholder={t('operator.fields.fullnamePlaceholder')} />

<TextElement name="email" type="email" label={t('operator.fields.email')} placeholder={t('operator.fields.emailPlaceholder')} />

<TextElement name="phone" label={t('operator.fields.phone')} placeholder={t('operator.fields.phonePlaceholder')} />

<SwitchElement name="active" label={t('common.status')} text={t('common.active')} />

{#if operator}
    <SwitchElement name="blocked" label={t('operator.fields.signIn')} text={t('operator.fields.blocked')} description={blockedHint} />

    <TextareaElement
        name="blocked_reason"
        label={t('operator.fields.blockedReason')}
        placeholder={t('operator.fields.blockedReasonPlaceholder')}
        showIf={(values) => values.blocked === true}
    />
{/if}

<PermissionMatrixElement name="permissions" label={t('operator.fields.permissions')} description={t('operator.fields.permissionsHint')} items={permissions} {modules} />
