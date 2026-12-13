<script lang="ts">
    /**
     * define import
     */

    import { useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import TwoFactorController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/TwoFactorController';
    import { AppForm, ButtonElement, FormActions, OtpElement, StaticElement } from '@/frontend/components/form';
    import { Separator } from '@/frontend/components/ui/separator';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';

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
    const logoutForm = useForm(AuthController.logout(), {});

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
    <ButtonElement submit label={form.processing ? t('auth.2fa.setup.confirming') : t('auth.2fa.setup.confirm')} />
{/snippet}

<AuthLayout title={t('auth.2fa.setup.title')} subtitle={t('auth.2fa.setup.description')}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        <StaticElement label={t('auth.2fa.setup.manualKey')} description={t('auth.2fa.setup.keyHint')}>
            <code class="login-setup-key">{secret}</code>
        </StaticElement>
        <ButtonElement variant="outline" icon="external-link" label={t('auth.2fa.setup.openApp')} href={otpauthUri} external full />
        <StaticElement label={t('auth.2fa.setup.recoveryTitle')} description={t('auth.2fa.setup.recoveryDesc')}>
            <ul class="login-recovery">
                {#each recoveryCodes as code (code)}
                    <li>{code}</li>
                {/each}
            </ul>
        </StaticElement>
        <Separator />
        <OtpElement name="code" label={t('auth.2fa.setup.codeLabel')} separator class="login-otp" onComplete={submit} />
    </AppForm>

    <AppForm form={logoutForm} precognitive={false} actions={null}>
        <FormActions>
            <ButtonElement submit variant="outline" icon="log-out" full label={t('auth.2fa.setup.logout')} />
        </FormActions>
    </AppForm>
</AuthLayout>
