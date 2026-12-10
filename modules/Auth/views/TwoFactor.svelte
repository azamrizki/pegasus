<script lang="ts">
    /**
     * define import
     */
    import { Form, Link } from '@inertiajs/svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldError, FieldGroup, FieldLabel } from '@/frontend/components/ui/field';
    import { Input } from '@/frontend/components/ui/input';
    import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot, REGEXP_ONLY_DIGITS } from '@/frontend/components/ui/input-otp';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import { PinInput } from '@/frontend/components/form';
    import TwoFactorController from '@/frontend/actions/Modules/Auth/Http/Controllers/TwoFactorController';
    import AuthCard from './partials/AuthCard.svelte';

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

    /**
     * define variable
     *
     * The server takes a 6-digit authenticator code, an `XXXXX-XXXXX` recovery code or the PIN in `code`.
     */
    let useRecovery = $state(false);
    const usePin = $derived(method === 'pin');
</script>

<AuthCard title={usePin ? t('auth.2fa.pinTitle') : t('auth.2fa.title')} subtitle={usePin ? t('auth.2fa.pinHint') : t('auth.2fa.challengeHint')}>
    <Form {...TwoFactorController.verify.form()} resetOnError>
        {#snippet children({ errors, processing, submit })}
            <FieldGroup>
                <Field data-invalid={!!errors.code}>
                    {#if usePin}
                        <FieldLabel for="code">{t('auth.2fa.pinLabel')}</FieldLabel>
                        <PinInput id="code" name="code" class="login-otp" invalid={!!errors.code} disabled={processing} onComplete={() => submit()} />
                    {:else if useRecovery}
                        <FieldLabel for="code">{t('auth.2fa.recoveryLabel')}</FieldLabel>
                        <Input id="code" name="code" autocomplete="off" placeholder={t('auth.2fa.recoveryPlaceholder')} aria-invalid={!!errors.code} required />
                    {:else}
                        <FieldLabel for="code">{t('auth.2fa.codeLabel')}</FieldLabel>
                        <InputOTP id="code" name="code" maxLength={6} pattern={REGEXP_ONLY_DIGITS} containerClass="login-otp" aria-invalid={!!errors.code} disabled={processing} onComplete={() => submit()}>
                            <InputOTPGroup>
                                <InputOTPSlot index={0} />
                                <InputOTPSlot index={1} />
                                <InputOTPSlot index={2} />
                            </InputOTPGroup>
                            <InputOTPSeparator />
                            <InputOTPGroup>
                                <InputOTPSlot index={3} />
                                <InputOTPSlot index={4} />
                                <InputOTPSlot index={5} />
                            </InputOTPGroup>
                        </InputOTP>
                    {/if}
                    <FieldError errors={[{ message: errors.code }]} />
                </Field>
                <Field>
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {processing ? t('auth.2fa.verifying') : t('auth.2fa.verify')}
                    </Button>
                    {#if !usePin}
                        <Button type="button" variant="link" class="login-switch" onclick={() => (useRecovery = !useRecovery)}>
                            {useRecovery ? t('auth.2fa.useAuthenticator') : t('auth.2fa.useRecovery')}
                        </Button>
                    {/if}
                </Field>
                <Link href={AuthController.showLogin.url()} class="login-back">{t('auth.2fa.backToLogin')}</Link>
            </FieldGroup>
        {/snippet}
    </Form>
</AuthCard>
