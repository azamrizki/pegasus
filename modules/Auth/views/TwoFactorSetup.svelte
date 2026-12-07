<script lang="ts">
    /**
     * define import
     */
    import { Form } from '@inertiajs/svelte';
    import { Button } from '@/frontend/components/ui/button';
    import { Field, FieldDescription, FieldError, FieldGroup, FieldLabel, FieldSeparator } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot, REGEXP_ONLY_DIGITS } from '@/frontend/components/ui/input-otp';
    import { Spinner } from '@/frontend/components/ui/spinner';
    import { useI18n } from '@/frontend/composables/useI18n';

    import AuthController from '@/frontend/actions/Modules/Auth/Http/Controllers/AuthController';
    import TwoFactorController from '@/frontend/actions/Modules/Auth/Http/Controllers/TwoFactorController';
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
</script>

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

    <Form {...TwoFactorController.confirm.form()} resetOnError>
        {#snippet children({ errors, processing, submit })}
            <FieldGroup>
                <Field data-invalid={!!errors.code}>
                    <FieldLabel for="code">{t('auth.2fa.setup.codeLabel')}</FieldLabel>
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
                    <FieldError errors={[{ message: errors.code }]} />
                </Field>
                <Field>
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        {processing ? t('auth.2fa.setup.confirming') : t('auth.2fa.setup.confirm')}
                    </Button>
                </Field>
            </FieldGroup>
        {/snippet}
    </Form>

    <Form {...AuthController.logout.form()}>
        <Button type="submit" variant="outline" class="w-full">
            <Icon name="log-out" />
            {t('auth.2fa.setup.logout')}
        </Button>
    </Form>
</AuthCard>
