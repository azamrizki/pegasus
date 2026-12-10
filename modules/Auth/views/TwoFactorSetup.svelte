<script lang="ts">
    /**
     * define import
     */

    import { Form, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import TwoFactorController from '@/frontend/actions/Modules/Auth/Http/Controllers/TwoFactorController';
    import { AppForm, OtpElement } from '@/frontend/components/form';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldDescription, FieldGroup, FieldLabel, FieldSeparator } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import AuthCard from './partials/AuthCard.svelte';

    /**
     * define types
     */
    interface Props {
        secret: string;
        otpauthUri: string;
        recoveryCodes: string[];
    }

    /**
     * define props
     *
     * No QR code: no QR library is installed, so the key is shown as text plus an `otpauth://` link that opens
     * the authenticator app on the device that has it.
     */
    let { secret, otpauthUri, recoveryCodes }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(TwoFactorController.confirm(), { code: '' });

    /**
     * define variable
     */
    const options = { onError: () => form.reset() };

    /**
     */

    /**
     * send the code as soon as all 6 digits are typed
     */
    function submit() {
        if (!form.processing) form.submit(options);
    }
</script>

{#snippet actions()}
    <Button type="submit" disabled={form.processing}>
        {#if form.processing}
            <Spinner />
        {/if}
        {form.processing ? t('auth.2fa.setup.confirming') : t('auth.2fa.setup.confirm')}
    </Button>
{/snippet}

<AuthCard title={t('auth.2fa.setup.title')} subtitle={t('auth.2fa.setup.description')}>
    <FieldGroup>
        <Field>
            <FieldDescription>{t('auth.2fa.setup.keyHint')}</FieldDescription>
            <FieldLabel>{t('auth.2fa.setup.manualKey')}</FieldLabel>
            <code class="login-setup-key">{secret}</code>
            <Button variant="outline" href={otpauthUri}>
                <Icon name="external-link" />
                {t('auth.2fa.setup.openApp')}
            </Button>
        </Field>
        <Field>
            <FieldLabel>{t('auth.2fa.setup.recoveryTitle')}</FieldLabel>
            <FieldDescription>{t('auth.2fa.setup.recoveryDesc')}</FieldDescription>
            <ul class="login-recovery">
                {#each recoveryCodes as code (code)}
                    <li>{code}</li>
                {/each}
            </ul>
        </Field>
        <FieldSeparator />
    </FieldGroup>

    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <OtpElement name="code" label={t('auth.2fa.setup.codeLabel')} separator class="login-otp" onComplete={submit} />
    </AppForm>

    <Form {...AuthController.logout.form()}>
        <Button type="submit" variant="outline" class="w-full">
            <Icon name="log-out" />
            {t('auth.2fa.setup.logout')}
        </Button>
    </Form>
</AuthCard>
