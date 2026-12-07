<script module lang="ts">
    /**
     * define layout
     */
    import AppLayout from '@/frontend/layouts/AppLayout.svelte';
    import SettingsLayout from './partials/SettingsLayout.svelte';

    export const layout = [AppLayout, SettingsLayout];
</script>

<script lang="ts">
    /**
     * define import
     */
    import { Form } from '@inertiajs/svelte';
    import { useI18n } from '@/frontend/composables/useI18n';

    import TwoFactorSettingsController from '@/frontend/actions/Modules/Auth/Http/Controllers/TwoFactorSettingsController';
    import AppHead from '@/frontend/components/AppHead.svelte';
    import { Badge } from '@/frontend/components/ui/badge';
    import { Button } from '@/frontend/components/ui/button';
    import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/frontend/components/ui/card';
    import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/frontend/components/ui/dialog';
    import { Field, FieldDescription, FieldError, FieldLabel } from '@/frontend/components/ui/field';
    import { Icon } from '@/frontend/components/ui/icon';
    import { Input } from '@/frontend/components/ui/input';
    import { InputOTP, InputOTPGroup, InputOTPSeparator, InputOTPSlot, REGEXP_ONLY_DIGITS } from '@/frontend/components/ui/input-otp';
    import { Spinner } from '@/frontend/components/ui/spinner';

    /**
     * define types
     */
    interface Setup {
        secret: string;
        otpauthUri: string;
    }

    interface Props {
        enabled: boolean;
        required: boolean;
        setup: Setup | null;
        recoveryCodes: string[] | null;
        recoveryCodesLeft: number;
    }

    /**
     * define props
     *
     * No QR code: no QR library is installed, so the key is shown as text plus an `otpauth://` link that opens
     * the authenticator app on the device that has it. `recoveryCodes` is only sent right after the confirmation.
     */
    let { enabled, required, setup, recoveryCodes, recoveryCodesLeft }: Props = $props();

    /**
     * define initialization
     */
    const { t } = useI18n();

    /**
     * define variable
     */
    let disabling = $state(false);
</script>

<AppHead title={t('settings.nav.twoFactor')} />

<Card class="settings-card">
    <CardHeader>
        <CardTitle class="settings-card-title">
            {t('settings.2fa.title')}
            {#if required}
                <Badge variant="secondary">{t('settings.2fa.requiredBadge')}</Badge>
            {/if}
        </CardTitle>
        <CardDescription>{t('settings.2fa.description')}</CardDescription>
    </CardHeader>
    <CardContent class="settings-stack">
        {#if enabled}
            <div class="settings-status" data-state="on">
                <Icon name="tabler:shield-check" class="settings-status-icon" />
                <div>
                    <p class="settings-status-title">{t('settings.2fa.activeTitle')}</p>
                    <p class="settings-status-description">
                        {t('settings.2fa.activeDesc')}
                        {t('settings.2fa.recoveryLeft', { count: recoveryCodesLeft })}
                    </p>
                </div>
            </div>

            {#if recoveryCodes}
                <div class="settings-recovery">
                    <p class="settings-recovery-title">
                        <Icon name="tabler:key" />
                        {t('settings.2fa.recoveryTitle')}
                    </p>
                    <p class="settings-recovery-description">{t('settings.2fa.recoveryOnce')} {t('settings.2fa.recoveryDesc')}</p>
                    <ul class="settings-recovery-codes">
                        {#each recoveryCodes as code (code)}
                            <li>{code}</li>
                        {/each}
                    </ul>
                </div>
            {/if}

            {#if required}
                <p class="settings-note">{t('settings.2fa.required')}</p>
            {:else}
                <div class="settings-actions">
                    <Button variant="destructive" onclick={() => (disabling = true)}>
                        <Icon name="tabler:shield-off" />
                        {t('settings.2fa.disable')}
                    </Button>
                </div>
            {/if}
        {:else if setup}
            <Field>
                <FieldDescription>{t('settings.2fa.keyHint')}</FieldDescription>
                <FieldLabel>{t('settings.2fa.manualKey')}</FieldLabel>
                <code class="settings-secret">{setup.secret}</code>
                <Button variant="outline" href={setup.otpauthUri} class="settings-open-app">
                    <Icon name="external-link" />
                    {t('settings.2fa.openApp')}
                </Button>
            </Field>

            <Form {...TwoFactorSettingsController.confirm.form()} class="settings-stack" options={{ preserveScroll: true }} resetOnError>
                {#snippet children({ errors, processing, submit })}
                    <Field data-invalid={!!errors.code}>
                        <FieldLabel for="settings-2fa-code">{t('settings.2fa.codeLabel')}</FieldLabel>
                        <InputOTP id="settings-2fa-code" name="code" maxLength={6} pattern={REGEXP_ONLY_DIGITS} aria-invalid={!!errors.code} disabled={processing} onComplete={() => submit()}>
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
                    <div class="settings-actions">
                        <Button type="submit" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {processing ? t('settings.2fa.confirming') : t('settings.2fa.confirm')}
                        </Button>
                    </div>
                {/snippet}
            </Form>

            <Form {...TwoFactorSettingsController.cancel.form()} options={{ preserveScroll: true }}>
                {#snippet children({ processing })}
                    <Button type="submit" variant="ghost" disabled={processing}>{t('settings.2fa.cancel')}</Button>
                {/snippet}
            </Form>
        {:else}
            <div class="settings-status" data-state="off">
                <Icon name="tabler:shield-off" class="settings-status-icon" />
                <div>
                    <p class="settings-status-title">{t('settings.2fa.inactiveTitle')}</p>
                    <p class="settings-status-description">{required ? t('settings.2fa.forcedDesc') : t('settings.2fa.inactiveDesc')}</p>
                </div>
            </div>

            <Form {...TwoFactorSettingsController.enable.form()} class="settings-actions" options={{ preserveScroll: true }}>
                {#snippet children({ processing })}
                    <Button type="submit" disabled={processing}>
                        {#if processing}
                            <Spinner />
                        {/if}
                        <Icon name="tabler:shield-lock" />
                        {t('settings.2fa.enable')}
                    </Button>
                {/snippet}
            </Form>
        {/if}
    </CardContent>
</Card>

{#if enabled && !required}
    <Dialog bind:open={disabling}>
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{t('settings.2fa.disableTitle')}</DialogTitle>
                <DialogDescription>{t('settings.2fa.disableDesc')}</DialogDescription>
            </DialogHeader>
            <Form {...TwoFactorSettingsController.disable.form()} class="settings-dialog-form" options={{ preserveScroll: true }} resetOnError onSuccess={() => (disabling = false)}>
                {#snippet children({ errors, processing })}
                    <Field data-invalid={!!errors.password}>
                        <FieldLabel for="settings-2fa-password">{t('settings.2fa.passwordLabel')}</FieldLabel>
                        <Input id="settings-2fa-password" name="password" type="password" autocomplete="current-password" aria-invalid={!!errors.password} disabled={processing} required />
                        <FieldError errors={[{ message: errors.password }]} />
                    </Field>
                    <DialogFooter>
                        <Button type="button" variant="outline" disabled={processing} onclick={() => (disabling = false)}>{t('common.cancel')}</Button>
                        <Button type="submit" variant="destructive" disabled={processing}>
                            {#if processing}
                                <Spinner />
                            {/if}
                            {t('settings.2fa.confirmDisable')}
                        </Button>
                    </DialogFooter>
                {/snippet}
            </Form>
        </DialogContent>
    </Dialog>
{/if}
