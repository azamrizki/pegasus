<!--
@component
OperatorFields — the fields shared by the create and edit forms, rendered inside an Inertia `<Form>` snippet.
Without `operator` the fields start empty and the username and password are required; with it they start from
the operator's values, the username is read-only and the blocked switch is shown.
-->
<script lang="ts">
    /**
     * define import
     */
    import type { EditableOperator, OperatorFormOptions } from './types';

    import { untrack } from 'svelte';
    import { PermissionMatrix } from '@/frontend/components/form';
    import { Field, FieldContent, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { InputGroup, InputGroupAddon, InputGroupButton, InputGroupInput } from '@/frontend/components/ui/input-group';
    import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/frontend/components/ui/select';
    import { Switch } from '@/frontend/components/ui/switch';
    import { Textarea } from '@/frontend/components/ui/textarea';
    import { useI18n } from '@/frontend/composables/useI18n';

    /**
     * define types
     */
    interface Props extends OperatorFormOptions {
        errors: Record<string, string | undefined>;
        processing: boolean;
        operator?: EditableOperator;
    }

    /**
     * define props
     */
    let { errors, processing, roles, permissions, modules, operator }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     *
     * The form owns these values once it is shown, so they start from the operator and are not re-derived.
     */
    let showPassword = $state(false);
    let blocked = $state(untrack(() => operator?.blocked ?? false));
    let selected = $state<string[]>(untrack(() => [...(operator?.permissions ?? [])]));
</script>

<Field class="crud-field-half" data-invalid={!!errors.role}>
    <FieldLabel for="operator-role">{t('operator.fields.role')}</FieldLabel>
    <Select name="role" defaultValue={operator?.role ?? undefined} disabled={processing}>
        <SelectTrigger id="operator-role" class="operator-select" aria-invalid={!!errors.role}>
            <SelectValue placeholder={t('common.placeholderSelect')} />
        </SelectTrigger>
        <SelectContent>
            {#each roles as role (role.id)}
                <SelectItem value={role.name}>{role.name}</SelectItem>
            {/each}
        </SelectContent>
    </Select>
    <FieldError errors={[{ message: errors.role }]} />
</Field>

<Field class="crud-field-half" data-invalid={!!errors.username}>
    <FieldLabel for="operator-username">{t('operator.fields.username')}</FieldLabel>
    {#if operator}
        <Input id="operator-username" value={operator.username} disabled />
    {:else}
        <Input id="operator-username" name="username" autocomplete="off" placeholder={t('operator.fields.usernamePlaceholder')} aria-invalid={!!errors.username} disabled={processing} required />
    {/if}
    <FieldError errors={[{ message: errors.username }]} />
</Field>

<Field class="crud-field-half" data-invalid={!!errors.password}>
    <FieldLabel for="operator-password">{t(operator ? 'operator.fields.passwordNew' : 'operator.fields.password')}</FieldLabel>
    <InputGroup>
        <InputGroupInput
            id="operator-password"
            name="password"
            type={showPassword ? 'text' : 'password'}
            autocomplete="new-password"
            placeholder={t(operator ? 'operator.fields.passwordNewPlaceholder' : 'operator.fields.passwordPlaceholder')}
            aria-invalid={!!errors.password}
            disabled={processing}
            required={!operator}
        />
        <InputGroupAddon align="inline-end">
            <InputGroupButton size="icon-xs" aria-label={t(showPassword ? 'operator.fields.hidePassword' : 'operator.fields.showPassword')} onclick={() => (showPassword = !showPassword)}>
                <Icon name={showPassword ? 'tabler:eye-off' : 'tabler:eye'} />
            </InputGroupButton>
        </InputGroupAddon>
    </InputGroup>
    <FieldError errors={[{ message: errors.password }]} />
</Field>

<Field class="crud-field-half" data-invalid={!!errors.fullname}>
    <FieldLabel for="operator-fullname">{t('operator.fields.fullname')}</FieldLabel>
    <Input id="operator-fullname" name="fullname" value={operator?.fullname ?? ''} placeholder={t('operator.fields.fullnamePlaceholder')} aria-invalid={!!errors.fullname} disabled={processing} />
    <FieldError errors={[{ message: errors.fullname }]} />
</Field>

<Field class="crud-field-half" data-invalid={!!errors.email}>
    <FieldLabel for="operator-email">{t('operator.fields.email')}</FieldLabel>
    <Input id="operator-email" name="email" type="email" value={operator?.email ?? ''} placeholder={t('operator.fields.emailPlaceholder')} aria-invalid={!!errors.email} disabled={processing} />
    <FieldError errors={[{ message: errors.email }]} />
</Field>

<Field class="crud-field-half" data-invalid={!!errors.phone}>
    <FieldLabel for="operator-phone">{t('operator.fields.phone')}</FieldLabel>
    <Input id="operator-phone" name="phone" value={operator?.phone ?? ''} placeholder={t('operator.fields.phonePlaceholder')} aria-invalid={!!errors.phone} disabled={processing} />
    <FieldError errors={[{ message: errors.phone }]} />
</Field>

<Field orientation="horizontal" class="crud-field-half" data-invalid={!!errors.active}>
    <Switch id="operator-active" name="active" value="1" defaultChecked={operator?.active ?? true} disabled={processing} />
    <FieldContent>
        <FieldLabel for="operator-active">{t('common.active')}</FieldLabel>
        <FieldError errors={[{ message: errors.active }]} />
    </FieldContent>
</Field>

{#if operator}
    <Field orientation="horizontal" class="crud-field-half" data-invalid={!!errors.blocked}>
        <Switch id="operator-blocked" name="blocked" value="1" bind:checked={blocked} disabled={processing} />
        <FieldContent>
            <FieldLabel for="operator-blocked">{t('operator.fields.blocked')}</FieldLabel>
            <FieldDescription>
                {t('operator.fields.blockedHint')}
                {t('operator.fields.loginAttempt', { count: operator.login_attempt })}
            </FieldDescription>
            <FieldError errors={[{ message: errors.blocked }]} />
        </FieldContent>
    </Field>

    {#if blocked}
        <Field data-invalid={!!errors.blocked_reason}>
            <FieldLabel for="operator-blocked-reason">{t('operator.fields.blockedReason')}</FieldLabel>
            <Textarea id="operator-blocked-reason" name="blocked_reason" value={operator.blocked_reason ?? ''} placeholder={t('operator.fields.blockedReasonPlaceholder')} aria-invalid={!!errors.blocked_reason} disabled={processing} />
            <FieldError errors={[{ message: errors.blocked_reason }]} />
        </Field>
    {/if}
{/if}

<Field>
    <PermissionMatrix name="permissions" label={t('operator.fields.permissions')} items={permissions} {modules} bind:value={selected} disabled={processing} error={errors.permissions} />
    <FieldDescription>{t('operator.fields.permissionsHint')}</FieldDescription>
</Field>
