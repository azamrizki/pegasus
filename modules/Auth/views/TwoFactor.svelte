<script lang="ts">
    /**
     * define import
     */

    import { Link, useForm } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/AuthController';
    import TwoFactorController from '@/frontend/wayfinder/actions/Modules/Auth/Http/Controllers/TwoFactorController';
    import { AppForm, ButtonElement, OtpElement, PinElement, TextElement } from '@/frontend/components/form';
    import AuthLayout from '@/frontend/layouts/AuthLayout.svelte';

    /**
     * define types
     */
    interface Props {
        /** `totp` once 2FA is confirmed, `pin` for an operator who only set a PIN */
        method: 'totp' | 'pin';
    }

    /**
     * define props
     */
    let { method }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();
    const form = useForm(TwoFactorController.verify(), { code: '' });

    /**
     * define variable
     *
     * The server takes a 6-digit authenticator code, an `XXXXX-XXXXX` recovery code or the PIN in `code`.
     */
    let useRecovery = $state(false);
    const usePin = $derived(method === 'pin');
    const options = { onError: () => form.reset() };

    /**
     */

    /**
     * send the code as soon as every box is filled
     */
    function submit() {
        if (!form.processing) form.submit(options);
    }

    /**
     * switch between the authenticator code and a recovery code, starting the new field empty
     */
    function toggleRecovery() {
        useRecovery = !useRecovery;
        form.reset('code');
    }
</script>

{#snippet actions()}
    <ButtonElement submit label={form.processing ? t('auth.2fa.verifying') : t('auth.2fa.verify')} />
    {#if !usePin}
        <ButtonElement variant="link" class="login-switch" label={useRecovery ? t('auth.2fa.useAuthenticator') : t('auth.2fa.useRecovery')} onclick={toggleRecovery} />
    {/if}
    <Link href={AuthController.showLogin.url()} class="login-back">{t('auth.2fa.backToLogin')}</Link>
{/snippet}

<AuthLayout title={usePin ? t('auth.2fa.pinTitle') : t('auth.2fa.title')} subtitle={usePin ? t('auth.2fa.pinHint') : t('auth.2fa.challengeHint')}>
    <AppForm {form} {options} precognitive={false} layout="stack" {actions} class="login-fields">
        {#if usePin}
            <PinElement name="code" label={t('auth.2fa.pinLabel')} class="login-otp" onComplete={submit} />
        {:else if useRecovery}
            <TextElement name="code" label={t('auth.2fa.recoveryLabel')} autocomplete="off" placeholder={t('auth.2fa.recoveryPlaceholder')} required />
        {:else}
            <OtpElement name="code" label={t('auth.2fa.codeLabel')} separator class="login-otp" onComplete={submit} />
        {/if}
    </AppForm>
</AuthLayout>
